/* Safe plain_math renderer using local KaTeX + mhchem when available (Rules R75-R79) */
(function () {
    'use strict';

    const MAX_SEGMENTS = 20;
    const MAX_CHARS = 2000;
    const MAX_DEPTH = 32;

    function maxNestingDepth(latex) {
        let depth = 0, max = 0;
        for (let i = 0; i < latex.length; i++) {
            const ch = latex[i];
            if (ch === '\\' && i + 1 < latex.length) { i++; continue; }
            if (ch === '{' || ch === '(' || ch === '[') { depth++; if (depth > max) max = depth; }
            else if (ch === '}' || ch === ')' || ch === ']') { depth = Math.max(0, depth - 1); }
        }
        return max;
    }

    function tokenizePlainMath(source) {
        const tokens = [];
        let i = 0, buf = '';
        while (i < source.length) {
            if (source[i] === '\\' && i + 1 < source.length && (source[i + 1] === '(' || source[i + 1] === '[')) {
                const display = source[i + 1] === '[';
                const close = display ? '\\]' : '\\)';
                const end = source.indexOf(close, i + 2);
                if (end === -1) {
                    buf += source.slice(i);
                    break;
                }
                if (buf) { tokens.push({ type: 'text', value: buf }); buf = ''; }
                tokens.push({ type: 'math', display, value: source.slice(i + 2, end), raw: source.slice(i, end + 2) });
                i = end + 2;
                continue;
            }
            buf += source[i++];
        }
        if (buf) tokens.push({ type: 'text', value: buf });
        return tokens;
    }

    function renderInto(el, source, format) {
        el.textContent = '';
        const text = String(source ?? '');
        if (format !== 'plain_math') {
            el.textContent = text;
            return { ok: true, errors: [] };
        }

        const tokens = tokenizePlainMath(text);
        const errors = [];
        let segCount = 0;

        for (const tok of tokens) {
            if (tok.type === 'text') {
                el.appendChild(document.createTextNode(tok.value));
                continue;
            }

            segCount++;
            if (segCount > MAX_SEGMENTS || tok.value.length > MAX_CHARS || maxNestingDepth(tok.value) > MAX_DEPTH) {
                const fb = document.createElement('span');
                fb.className = 'math-fallback';
                fb.title = 'Melebihi batas keamanan rendering rumus';
                fb.textContent = tok.raw;
                el.appendChild(fb);
                errors.push('Batas struktur/panjang rumus terlampaui.');
                continue;
            }

            if (typeof window.katex === 'undefined') {
                const fb = document.createElement('span');
                fb.className = 'math-fallback';
                fb.title = 'Aset KaTeX lokal belum terpasang — sumber ditampilkan sebagai teks aman';
                fb.textContent = tok.raw;
                el.appendChild(fb);
                continue;
            }

            const holder = document.createElement(tok.display ? 'div' : 'span');
            if (tok.display) holder.className = 'math-display';
            try {
                window.katex.render(tok.value, holder, {
                    displayMode: tok.display,
                    trust: false,
                    maxExpand: 1000,
                    maxSize: 20,
                    output: 'htmlAndMathml',
                    strict: 'warn',
                    throwOnError: true,
                    macros: {},
                });
                el.appendChild(holder);
            } catch (err) {
                const fb = document.createElement('span');
                fb.className = 'math-fallback';
                fb.title = String(err.message || 'Kesalahan sintaks rumus');
                fb.textContent = tok.raw;
                el.appendChild(fb);
                errors.push(String(err.message || 'Kesalahan sintaks rumus'));
            }
        }

        return { ok: errors.length === 0, errors };
    }

    function renderAll() {
        document.querySelectorAll('[data-math-format]').forEach(el => {
            const fmt = el.getAttribute('data-math-format') || 'plain';
            if (fmt === 'plain_math') {
                renderInto(el, el.textContent, 'plain_math');
            }
        });
    }

    window.ExamMath = { renderInto, renderAll };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', renderAll);
    } else {
        renderAll();
    }
})();
