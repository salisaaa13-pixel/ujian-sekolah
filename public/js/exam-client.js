/* Exam Delivery Client — optimistic locking, mutation_id replay, offline sessionStorage buffer, XHR uploads (Rules R29-R39, R68-R70) */
(function () {
    'use strict';

    const root = document.getElementById('examApp');
    if (!root) return;

    const payload = JSON.parse(document.getElementById('examPayload').textContent);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
    const basePrefix = `/l/${encodeURIComponent(payload.tenant_slug)}`;
    const expiresAtMs = Date.parse(payload.expires_at);
    const serverOffsetMs = Date.parse(payload.server_time) - Date.now();
    const bufferKey = `exam_buf:${payload.tenant_id}:${payload.user_id}:${payload.attempt_id}`;
    const BUFFER_TTL_MS = 24 * 3600 * 1000;
    const RETRY_DELAYS = [1000, 2000, 5000, 10000];

    let storageAvailable = true;
    try { sessionStorage.setItem('__t', '1'); sessionStorage.removeItem('__t'); } catch { storageAvailable = false; }

    let currentIdx = 0;
    let isOnline = navigator.onLine;
    let submitted = false;
    const inFlight = new Map();
    const timers = new Map();
    const maxFlushTimers = new Map();
    const retryCounts = new Map();
    const pendingUploads = new Map(); // localId -> { questionId, state, progress, label }
    const answers = new Map(); // questionId -> local state

    function uuid() {
        if (crypto && crypto.randomUUID) return crypto.randomUUID();
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
            const r = Math.random() * 16 | 0;
            return (c === 'x' ? r : (r & 0x3 | 0x8)).toString(16);
        });
    }

    function serverNowMs() { return Date.now() + serverOffsetMs; }

    function loadBuffer() {
        if (!storageAvailable) return {};
        try {
            const raw = sessionStorage.getItem(bufferKey);
            if (!raw) return {};
            const parsed = JSON.parse(raw);
            if (Date.now() - (parsed.savedAt || 0) > BUFFER_TTL_MS) {
                sessionStorage.removeItem(bufferKey);
                return {};
            }
            return parsed.items || {};
        } catch { return {}; }
    }

    function persistBuffer() {
        if (!storageAvailable) return;
        const items = {};
        answers.forEach((st, qid) => {
            if (st.dirty) {
                items[qid] = {
                    version: st.version,
                    is_flagged: st.is_flagged,
                    selected_option_ids: st.selected_option_ids,
                    answer_text: st.answer_text,
                    answer_format: st.answer_format,
                    attachment_ids: st.attachments.map(a => a.id),
                    rev: st.rev,
                };
            }
        });
        try {
            sessionStorage.setItem(bufferKey, JSON.stringify({ savedAt: Date.now(), items }));
        } catch {}
    }

    function clearBuffer() {
        if (storageAvailable) try { sessionStorage.removeItem(bufferKey); } catch {}
    }

    // Initialize local answers from server payload + merge any dirty sessionStorage entries
    const buf = loadBuffer();
    for (const q of payload.questions) {
        const srv = q.answer;
        const local = buf[q.id];
        answers.set(q.id, {
            answer_id: srv.id,
            version: srv.version,
            is_flagged: local ? Boolean(local.is_flagged) : Boolean(srv.is_flagged),
            selected_option_ids: local ? (local.selected_option_ids || []) : [...(srv.selected_option_ids || [])],
            answer_text: local ? String(local.answer_text || '') : String(srv.answer_text || ''),
            answer_format: local ? (local.answer_format || 'plain') : (srv.answer_format || 'plain'),
            attachments: [...(srv.attachments || [])],
            rev: local ? (local.rev || 1) : 0,
            ackedRev: 0,
            dirty: Boolean(local),
            status: local ? 'Belum tersimpan (dipulihkan)' : 'Tersimpan',
            conflict: null,
            mutation_id: null,
            lastPayloadKey: null,
        });
    }

    if (!storageAvailable) {
        const warn = document.getElementById('storageWarning');
        if (warn) warn.style.display = 'block';
    }

    function updateConnectionBadge() {
        const el = document.getElementById('connStatus');
        if (!el) return;
        let dirtyCount = 0;
        answers.forEach(s => { if (s.dirty) dirtyCount++; });
        if (!isOnline) {
            el.textContent = `Offline (${dirtyCount} belum tersimpan)`;
            el.className = 'badge badge-danger';
        } else if (dirtyCount > 0) {
            el.textContent = `Online — ${dirtyCount} perubahan menunggu`;
            el.className = 'badge badge-warn';
        } else {
            el.textContent = 'Online — Semua tersimpan';
            el.className = 'badge badge-ok';
        }
    }

    function updateTimer() {
        const el = document.getElementById('timerBox');
        if (!el || submitted) return;
        const left = Math.max(0, Math.floor((expiresAtMs - serverNowMs()) / 1000));
        const h = Math.floor(left / 3600);
        const m = Math.floor((left % 3600) / 60);
        const s = left % 60;
        el.textContent = (h > 0 ? String(h).padStart(2, '0') + ':' : '') + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        el.className = 'timer-box' + (left <= 60 ? ' danger' : left <= 300 ? ' warning' : '');
        if (left <= 0) {
            el.textContent = '00:00';
            autoFinalize();
        }
    }

    function buildSaveBody(q, st) {
        if (!st.mutation_id || st.lastPayloadKey !== st.rev) {
            st.mutation_id = uuid();
            st.lastPayloadKey = st.rev;
        }
        const base = {
            question_id: q.id,
            expected_version: st.version,
            mutation_id: st.mutation_id,
            is_flagged: st.is_flagged,
        };
        if (q.type === 'essay') {
            base.answer_text = st.answer_text;
            base.answer_format = st.answer_format;
            base.attachment_ids = st.attachments.map(a => a.id);
        } else {
            base.selected_option_ids = st.selected_option_ids;
        }
        return base;
    }

    function scheduleSave(q, delayMs, isEssay) {
        if (submitted) return;
        const st = answers.get(q.id);
        st.rev++;
        st.dirty = true;
        st.status = 'Belum tersimpan';
        persistBuffer();
        updateConnectionBadge();
        renderStatusLabel(q.id);

        clearTimeout(timers.get(q.id));
        timers.set(q.id, setTimeout(() => flushQuestion(q), delayMs));

        if (isEssay && !maxFlushTimers.has(q.id)) {
            maxFlushTimers.set(q.id, setTimeout(() => {
                maxFlushTimers.delete(q.id);
                flushQuestion(q);
            }, 5000));
        }
    }

    async function flushQuestion(q) {
        if (submitted || inFlight.get(q.id)) return;
        clearTimeout(timers.get(q.id));
        if (maxFlushTimers.has(q.id)) { clearTimeout(maxFlushTimers.get(q.id)); maxFlushTimers.delete(q.id); }

        const st = answers.get(q.id);
        if (!st.dirty) return;

        const sentRev = st.rev;
        const body = buildSaveBody(q, st);
        inFlight.set(q.id, true);
        st.status = 'Menyimpan...';
        renderStatusLabel(q.id);

        try {
            const resp = await fetch(`${basePrefix}/attempts/${encodeURIComponent(payload.attempt_id)}/answers/${encodeURIComponent(q.id)}`, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                body: JSON.stringify(body),
            });
            inFlight.set(q.id, false);

            if (resp.status === 401 || resp.status === 419) {
                st.status = 'Sesi habis — login ulang (draft lokal aman)';
                renderStatusLabel(q.id);
                return;
            }

            const data = await resp.json().catch(() => ({}));

            if (resp.ok) {
                st.version = data.version;
                st.ackedRev = Math.max(st.ackedRev, sentRev);
                retryCounts.set(q.id, 0);
                if (st.rev === sentRev) {
                    st.dirty = false;
                    st.status = 'Tersimpan';
                    st.conflict = null;
                } else {
                    st.status = 'Belum tersimpan';
                    setTimeout(() => flushQuestion(q), 50);
                }
                persistBuffer();
                updateConnectionBadge();
                renderStatusLabel(q.id);
                return;
            }

            if (resp.status === 409) {
                st.status = 'Konflik perubahan';
                st.conflict = data.current || null;
                renderStatusLabel(q.id);
                renderQuestion();
                return;
            }

            if (resp.status === 422 && (data.error === 'attempt_expired' || data.error === 'attempt_submitted')) {
                clearBuffer();
                submitted = true;
                window.location.reload();
                return;
            }

            st.status = `Gagal tersimpan: ${data.message || resp.status}`;
            renderStatusLabel(q.id);
            scheduleRetry(q);
        } catch {
            inFlight.set(q.id, false);
            st.status = 'Gagal tersimpan (koneksi terputus)';
            renderStatusLabel(q.id);
            scheduleRetry(q);
        }
    }

    function scheduleRetry(q) {
        const attempts = retryCounts.get(q.id) || 0;
        const base = RETRY_DELAYS[Math.min(attempts, RETRY_DELAYS.length - 1)];
        const jitter = Math.floor(Math.random() * 400);
        retryCounts.set(q.id, attempts + 1);
        clearTimeout(timers.get(q.id));
        timers.set(q.id, setTimeout(() => flushQuestion(q), base + jitter));
    }

    function renderStatusLabel(qid) {
        const q = payload.questions[currentIdx];
        if (!q || q.id !== qid) return;
        const el = document.getElementById('saveStatusLabel');
        if (!el) return;
        const st = answers.get(qid);
        el.textContent = st.status;
        el.className = 'badge ' + (
            st.status === 'Tersimpan' ? 'badge-ok' :
            st.status.includes('Konflik') || st.status.includes('Gagal') || st.status.includes('Sesi') ? 'badge-danger' :
            'badge-warn'
        );
    }

    function isAnswered(q) {
        const st = answers.get(q.id);
        if (q.type === 'essay') return st.answer_text.trim().length > 0 || st.attachments.length > 0;
        return st.selected_option_ids.length > 0;
    }

    function renderAttachments(container, atts, removable, onRemove) {
        for (const att of atts) {
            const box = document.createElement('div');
            box.style.margin = '8px 0';
            if (att.category === 'image') {
                const img = document.createElement('img');
                img.src = att.url;
                img.alt = att.label || att.original_name;
                img.style.maxWidth = '100%';
                img.style.maxHeight = '320px';
                img.style.borderRadius = '6px';
                box.appendChild(img);
            } else if (att.category === 'audio') {
                const au = document.createElement('audio');
                au.controls = true;
                au.preload = 'none';
                au.src = att.url;
                box.appendChild(au);
            } else if (att.category === 'video') {
                const vi = document.createElement('video');
                vi.controls = true;
                vi.preload = 'none';
                vi.src = att.url;
                vi.style.maxWidth = '100%';
                box.appendChild(vi);
            }
            const link = document.createElement('a');
            link.href = att.url;
            link.textContent = `Unduh: ${att.label || att.original_name}`;
            link.className = 'btn btn-secondary btn-sm';
            link.style.marginLeft = '6px';
            box.appendChild(link);
            if (removable) {
                const rm = document.createElement('button');
                rm.type = 'button';
                rm.className = 'btn btn-danger btn-sm';
                rm.style.marginLeft = '6px';
                rm.textContent = 'Lepas';
                rm.addEventListener('click', () => onRemove(att.id));
                box.appendChild(rm);
            }
            container.appendChild(box);
        }
    }

    function uploadEssayFile(q, file) {
        const st = answers.get(q.id);
        const localId = uuid();
        const entry = { questionId: q.id, state: 'Mengunggah...', progress: 0, label: file.name };
        pendingUploads.set(localId, entry);
        renderQuestion();

        fetch(`${basePrefix}/attachments/reservations`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({
                target_type: 'answer',
                question_id: q.id,
                answer_id: st.answer_id,
                upload_request_id: uuid(),
                original_name: file.name,
                label: file.name,
                declared_size_bytes: file.size,
            }),
        })
        .then(async r => {
            const data = await r.json().catch(() => ({}));
            if (!r.ok) throw new Error(data.message || `Reservasi gagal (${r.status})`);
            return data;
        })
        .then(resData => {
            return new Promise((resolve, reject) => {
                const xhr = new XMLHttpRequest();
                xhr.open('POST', resData.upload_url, true);
                xhr.setRequestHeader('X-CSRF-TOKEN', csrf);
                xhr.setRequestHeader('Accept', 'application/json');
                xhr.upload.onprogress = e => {
                    if (e.lengthComputable) {
                        entry.progress = Math.round((e.loaded / e.total) * 100);
                        entry.state = entry.progress < 100 ? `Mengunggah ${entry.progress}%` : 'Memeriksa file...';
                        renderUploadStatusOnly();
                    }
                };
                xhr.onload = () => {
                    let json = {};
                    try { json = JSON.parse(xhr.responseText); } catch {}
                    if (xhr.status >= 200 && xhr.status < 300) resolve(json);
                    else reject(new Error(json.message || `Upload gagal (${xhr.status})`));
                };
                xhr.onerror = () => reject(new Error('Koneksi terputus saat mengunggah'));
                const fd = new FormData();
                fd.append('file', file);
                xhr.send(fd);
            });
        })
        .then(uploadData => {
            pendingUploads.delete(localId);
            const att = uploadData.attachment;
            att.url = `${basePrefix}/attachments/${encodeURIComponent(att.id)}/content`;
            st.attachments.push(att);
            scheduleSave(q, 50, false);
            renderQuestion();
        })
        .catch(err => {
            entry.state = `Gagal: ${err.message}`;
            renderUploadStatusOnly();
        });
    }

    function renderUploadStatusOnly() {
        const box = document.getElementById('pendingUploadsBox');
        if (!box) return;
        box.textContent = '';
        pendingUploads.forEach((entry, id) => {
            const p = document.createElement('div');
            p.className = 'hint';
            p.textContent = `${entry.label}: ${entry.state}`;
            box.appendChild(p);
        });
    }

    function renderQuestion() {
        const q = payload.questions[currentIdx];
        const st = answers.get(q.id);
        document.getElementById('qNumber').textContent = `Soal ${q.position} dari ${payload.questions.length} (${q.points} poin)`;
        const typeNames = { single_choice: 'Pilihan Tunggal', multiple_choice: 'Pilihan Beberapa Jawaban', true_false: 'Benar / Salah', essay: 'Esai' };
        document.getElementById('qType').textContent = typeNames[q.type] || q.type;
        renderStatusLabel(q.id);

        const bodyEl = document.getElementById('qBody');
        bodyEl.textContent = '';

        if (st.conflict) {
            const alert = document.createElement('div');
            alert.className = 'alert alert-warning';
            alert.textContent = 'Terjadi konflik versi dengan tab lain. Pilih tindakan: ';
            const useServer = document.createElement('button');
            useServer.type = 'button';
            useServer.className = 'btn btn-secondary btn-sm';
            useServer.textContent = 'Gunakan versi server';
            useServer.addEventListener('click', () => {
                st.version = st.conflict.version;
                st.is_flagged = Boolean(st.conflict.is_flagged);
                st.selected_option_ids = st.conflict.selected_option_ids || [];
                st.answer_text = st.conflict.answer_text || '';
                st.answer_format = st.conflict.answer_format || 'plain';
                st.dirty = false;
                st.conflict = null;
                st.status = 'Tersimpan';
                persistBuffer();
                renderQuestion();
            });
            const keepMine = document.createElement('button');
            keepMine.type = 'button';
            keepMine.className = 'btn btn-primary btn-sm';
            keepMine.style.marginLeft = '6px';
            keepMine.textContent = 'Simpan ulang jawaban saya';
            keepMine.addEventListener('click', () => {
                st.version = st.conflict.version;
                st.conflict = null;
                scheduleSave(q, 50, false);
                renderQuestion();
            });
            alert.appendChild(useServer);
            alert.appendChild(keepMine);
            bodyEl.appendChild(alert);
        }

        const stem = document.createElement('div');
        stem.className = 'pre-text';
        stem.style.marginBottom = '12px';
        stem.style.fontSize = '15px';
        if (window.ExamMath) window.ExamMath.renderInto(stem, q.body_text, q.body_format);
        else stem.textContent = q.body_text;
        bodyEl.appendChild(stem);

        if (q.attachments.length) {
            renderAttachments(bodyEl, q.attachments, false);
        }

        if (q.type === 'essay') {
            const mode = q.response_mode || 'text';
            if (mode === 'text' || mode === 'mixed') {
                const wrap = document.createElement('div');
                wrap.className = 'field';
                const toolbar = document.createElement('div');
                toolbar.className = 'math-toolbar';
                const fmtSel = document.createElement('select');
                fmtSel.style.width = 'auto';
                fmtSel.style.marginBottom = '6px';
                [['plain', 'Teks Biasa'], ['plain_math', 'Teks + Rumus (KaTeX)']].forEach(([v, l]) => {
                    const opt = document.createElement('option');
                    opt.value = v; opt.textContent = l;
                    if (st.answer_format === v) opt.selected = true;
                    fmtSel.appendChild(opt);
                });
                const ta = document.createElement('textarea');
                ta.maxLength = 10000;
                ta.value = st.answer_text;
                ta.placeholder = 'Ketik jawaban esai di sini...';
                const preview = document.createElement('div');
                preview.className = 'hint pre-text';
                preview.style.marginTop = '6px';

                ta.addEventListener('input', () => {
                    st.answer_text = ta.value;
                    scheduleSave(q, 1000, true);
                    renderGrid();
                });
                fmtSel.addEventListener('change', () => {
                    st.answer_format = fmtSel.value;
                    scheduleSave(q, 300, false);
                });

                wrap.appendChild(fmtSel);
                wrap.appendChild(toolbar);
                wrap.appendChild(ta);
                wrap.appendChild(preview);
                bodyEl.appendChild(wrap);
                if (window.MathEditor) window.MathEditor.attach(toolbar, ta, fmtSel, preview);
            }

            if (mode === 'files' || mode === 'mixed') {
                const fileBox = document.createElement('div');
                fileBox.className = 'field';
                const lbl = document.createElement('label');
                lbl.textContent = `Lampiran Jawaban (maks ${q.answer_max_files} file, total ${Math.round((q.answer_max_total_bytes || 0) / 1048576)} MiB)`;
                const input = document.createElement('input');
                input.type = 'file';
                input.addEventListener('change', () => {
                    if (input.files && input.files[0]) {
                        uploadEssayFile(q, input.files[0]);
                        input.value = '';
                    }
                });
                const pbox = document.createElement('div');
                pbox.id = 'pendingUploadsBox';
                fileBox.appendChild(lbl);
                fileBox.appendChild(input);
                fileBox.appendChild(pbox);
                renderAttachments(fileBox, st.attachments, true, attId => {
                    st.attachments = st.attachments.filter(a => a.id !== attId);
                    scheduleSave(q, 50, false);
                    renderQuestion();
                });
                bodyEl.appendChild(fileBox);
                renderUploadStatusOnly();
            }
        } else {
            const isMulti = q.type === 'multiple_choice';
            for (const opt of q.options) {
                const lbl = document.createElement('label');
                const checked = st.selected_option_ids.includes(opt.id);
                lbl.className = 'option-row' + (checked ? ' selected' : '');
                const inp = document.createElement('input');
                inp.type = isMulti ? 'checkbox' : 'radio';
                inp.name = `opt_${q.id}`;
                inp.checked = checked;
                inp.addEventListener('change', () => {
                    if (isMulti) {
                        const set = new Set(st.selected_option_ids);
                        if (inp.checked) set.add(opt.id); else set.delete(opt.id);
                        st.selected_option_ids = [...set].sort();
                    } else {
                        st.selected_option_ids = inp.checked ? [opt.id] : [];
                    }
                    scheduleSave(q, 300, false);
                    renderQuestion();
                });
                const content = document.createElement('div');
                const span = document.createElement('div');
                if (window.ExamMath) window.ExamMath.renderInto(span, opt.option_text, opt.option_format);
                else span.textContent = opt.option_text;
                content.appendChild(span);
                if (opt.attachments && opt.attachments.length) {
                    renderAttachments(content, opt.attachments, false);
                }
                lbl.appendChild(inp);
                lbl.appendChild(content);
                bodyEl.appendChild(lbl);
            }
        }

        const flagBtn = document.getElementById('flagBtn');
        flagBtn.textContent = st.is_flagged ? 'Batalkan Ragu-ragu' : 'Tandai Ragu-ragu';
        document.getElementById('prevBtn').disabled = currentIdx === 0;
        document.getElementById('nextBtn').disabled = currentIdx === payload.questions.length - 1;
        renderGrid();
        updateConnectionBadge();
    }

    function renderGrid() {
        const grid = document.getElementById('numGrid');
        grid.textContent = '';
        let answered = 0, flagged = 0;
        payload.questions.forEach((q, i) => {
            const st = answers.get(q.id);
            const ans = isAnswered(q);
            if (ans) answered++;
            if (st.is_flagged) flagged++;
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = String(q.position);
            b.className = 'num-btn' + (st.is_flagged ? ' flagged' : ans ? ' answered' : '') + (i === currentIdx ? ' current' : '');
            b.addEventListener('click', () => { currentIdx = i; renderQuestion(); });
            grid.appendChild(b);
        });
        document.getElementById('summaryAnswered').textContent = String(answered);
        document.getElementById('summaryEmpty').textContent = String(payload.questions.length - answered);
        document.getElementById('summaryFlagged').textContent = String(flagged);
        document.getElementById('progressBar').style.width = `${payload.questions.length ? (answered / payload.questions.length) * 100 : 0}%`;
    }

    async function performSubmit() {
        if (submitted) return;
        const batch = [];
        for (const q of payload.questions) {
            const st = answers.get(q.id);
            if (st.dirty) batch.push(buildSaveBody(q, st));
        }
        const resp = await fetch(`${basePrefix}/attempts/${encodeURIComponent(payload.attempt_id)}/submit`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ answers: batch }),
        });
        const data = await resp.json().catch(() => ({}));
        if (resp.ok) {
            submitted = true;
            clearBuffer();
            window.location.href = data.redirect_url || window.location.href;
        } else {
            alert(data.message || 'Gagal mengumpulkan ujian. Periksa konflik atau koneksi.');
        }
    }

    function autoFinalize() {
        if (submitted) return;
        submitted = true;
        clearBuffer();
        performSubmit().catch(() => window.location.reload());
    }

    document.getElementById('prevBtn').addEventListener('click', () => { if (currentIdx > 0) { currentIdx--; renderQuestion(); } });
    document.getElementById('nextBtn').addEventListener('click', () => { if (currentIdx < payload.questions.length - 1) { currentIdx++; renderQuestion(); } });
    document.getElementById('flagBtn').addEventListener('click', () => {
        const q = payload.questions[currentIdx];
        const st = answers.get(q.id);
        st.is_flagged = !st.is_flagged;
        scheduleSave(q, 300, false);
        renderQuestion();
    });

    const modal = document.getElementById('submitModal');
    document.getElementById('openSubmitBtn').addEventListener('click', () => {
        const empty = payload.questions.filter(q => !isAnswered(q)).length;
        const flagged = payload.questions.filter(q => answers.get(q.id).is_flagged).length;
        const uploading = pendingUploads.size;
        let msg = `Soal kosong: ${empty}, Ragu-ragu: ${flagged}.`;
        if (uploading > 0) msg += ` PERINGATAN: Masih ada ${uploading} file yang sedang diunggah dan TIDAK ikut terkumpul jika lanjut sekarang.`;
        document.getElementById('submitModalMsg').textContent = msg;
        modal.classList.add('show');
    });
    document.getElementById('cancelSubmitBtn').addEventListener('click', () => modal.classList.remove('show'));
    document.getElementById('confirmSubmitBtn').addEventListener('click', () => { modal.classList.remove('show'); performSubmit(); });

    window.addEventListener('online', () => { isOnline = true; updateConnectionBadge(); payload.questions.forEach(q => flushQuestion(q)); });
    window.addEventListener('offline', () => { isOnline = false; updateConnectionBadge(); });

    updateTimer();
    setInterval(updateTimer, 1000);
    renderQuestion();

    // Flush any recovered dirty items from sessionStorage
    payload.questions.forEach(q => { if (answers.get(q.id).dirty) flushQuestion(q); });
})();
