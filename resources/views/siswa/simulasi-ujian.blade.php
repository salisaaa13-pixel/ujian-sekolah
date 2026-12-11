
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulasi Pengerjaan Ujian</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f1f5f9;
            color: #26354a;
        }

        .header {
            background: linear-gradient(120deg, #102b53, #24558c);
            color: white;
            padding: 20px 5%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
        }

        .header h2 { font-size: 20px; }
        .header p { color: #dce8f7; margin-top: 6px; font-size: 13px; }

        .timer {
            background: white;
            color: #102b53;
            padding: 12px 20px;
            border-radius: 10px;
            font-size: 20px;
            font-weight: bold;
            min-width: 110px;
            text-align: center;
        }

        .container {
            max-width: 1200px;
            margin: 25px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) 280px;
            gap: 20px;
        }

        .card {
            background: white;
            border-radius: 12px;
            padding: 25px;
            box-shadow: 0 3px 12px rgba(0,0,0,.04);
            margin-bottom: 20px;
        }

        .question-top {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            align-items: center;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 17px;
            margin-bottom: 22px;
        }

        .number {
            color: #1d4ed8;
            font-weight: bold;
        }

        .type {
            background: #dbeafe;
            color: #1e40af;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 12px;
        }

        .question {
            font-size: 17px;
            line-height: 1.8;
            margin-bottom: 22px;
            color: #1e293b;
        }

        .options {
            display: grid;
            gap: 12px;
        }

        .option {
            display: flex;
            gap: 12px;
            align-items: center;
            padding: 15px;
            border: 1px solid #dbe2ea;
            border-radius: 9px;
            cursor: pointer;
            transition: .2s;
        }

        .option:hover {
            border-color: #2563eb;
            background: #eff6ff;
        }

        .option.selected {
            border-color: #2563eb;
            background: #eff6ff;
        }

        .option input {
            accent-color: #2563eb;
            width: 17px;
            height: 17px;
        }

        .actions {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        button {
            border: none;
            padding: 12px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            font-size: 13px;
        }

        button:disabled {
            opacity: .4;
            cursor: not-allowed;
        }

        .btn-back { background: #e2e8f0; color: #334155; }
        .btn-next { background: #2563eb; color: white; }
        .btn-flag { background: #fff7ed; color: #c2410c; }
        .btn-submit { background: #16a34a; color: white; width: 100%; margin-top: 18px; }

        .side-title {
            color: #102b53;
            font-size: 16px;
            margin-bottom: 15px;
        }

        .legend {
            display: flex;
            gap: 13px;
            flex-wrap: wrap;
            font-size: 11px;
            color: #64748b;
            margin-bottom: 17px;
        }

        .dot {
            display: inline-block;
            width: 10px;
            height: 10px;
            border-radius: 3px;
            margin-right: 5px;
        }

        .dot-answered { background: #2563eb; }
        .dot-flagged { background: #f59e0b; }
        .dot-empty { background: #e2e8f0; }

        .numbers {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 9px;
        }

        .number-btn {
            background: #e2e8f0;
            color: #334155;
            padding: 12px 5px;
        }

        .number-btn.answered {
            background: #2563eb;
            color: white;
        }

        .number-btn.flagged {
            background: #f59e0b;
            color: white;
        }

        .number-btn.current {
            outline: 3px solid #93c5fd;
            outline-offset: 2px;
        }

        .progress {
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin: 12px 0;
        }

        .progress-bar {
            height: 100%;
            background: #2563eb;
            width: 0;
            transition: .2s;
        }

        .summary {
            color: #64748b;
            font-size: 13px;
            line-height: 1.8;
        }

        .notice {
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            padding: 13px;
            border-radius: 8px;
            color: #1e40af;
            font-size: 12px;
            line-height: 1.6;
            margin-top: 15px;
        }

        .modal {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(15,23,42,.6);
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 10;
        }

        .modal.show { display: flex; }

        .modal-content {
            background: white;
            padding: 28px;
            border-radius: 14px;
            max-width: 420px;
            width: 100%;
            text-align: center;
        }

        .modal-content h2 { color: #102b53; margin-bottom: 12px; }
        .modal-content p { color: #64748b; line-height: 1.6; margin-bottom: 20px; }

        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: center;
        }

        @media(max-width: 800px) {
            .container { grid-template-columns: 1fr; }
            .header { align-items: flex-start; }
        }

        @media(max-width: 500px) {
            .header { flex-direction: column; }
            .card { padding: 18px; }
            .actions button { flex: 1; }
        }
    </style>
</head>

<body>

<header class="header">
    <div>
        <h2>APLIKASI UJIAN ONLINE</h2>
        <p>Simulasi Pengerjaan Ujian Siswa</p>
    </div>
    <div class="timer" id="timer">30:00</div>
</header>

<main class="container">

    <section>
        <div class="card">
            <div class="question-top">
                <span class="number" id="questionNumber">Soal Nomor 1</span>
                <span class="type">Pilihan Ganda</span>
            </div>

            <div class="question" id="questionText"></div>
            <div class="options" id="options"></div>

            <div class="actions">
                <button class="btn-back" id="previousBtn" onclick="previousQuestion()">← Sebelumnya</button>
                <button class="btn-flag" id="flagBtn" onclick="toggleFlag()">⚑ Ragu-ragu</button>
                <button class="btn-next" id="nextBtn" onclick="nextQuestion()">Selanjutnya →</button>
            </div>
        </div>

        <div class="notice">
            Ini adalah halaman simulasi. Jawaban dan timer hanya berjalan di browser
            dan belum disimpan ke database.
        </div>
    </section>

    <aside>
        <div class="card">
            <h3 class="side-title">Navigasi Soal</h3>

            <div class="legend">
                <span><i class="dot dot-answered"></i>Dijawab</span>
                <span><i class="dot dot-flagged"></i>Ragu-ragu</span>
                <span><i class="dot dot-empty"></i>Kosong</span>
            </div>

            <div class="numbers" id="questionNumbers"></div>
        </div>

        <div class="card">
            <h3 class="side-title">Ringkasan Pengerjaan</h3>
            <div class="summary">
                <p>Total soal: <strong id="totalQuestions">5</strong></p>
                <p>Sudah dijawab: <strong id="answeredCount">0</strong></p>
                <p>Belum dijawab: <strong id="unansweredCount">5</strong></p>
                <p>Ragu-ragu: <strong id="flaggedCount">0</strong></p>
            </div>

            <div class="progress">
                <div class="progress-bar" id="progressBar"></div>
            </div>

            <button class="btn-submit" onclick="openSubmitModal()">
                Kumpulkan Jawaban
            </button>
        </div>
    </aside>

</main>

<div class="modal" id="submitModal">
    <div class="modal-content">
        <h2>Simulasi Selesai?</h2>
        <p id="submitMessage"></p>
        <div class="modal-actions">
            <button class="btn-back" onclick="closeSubmitModal()">Periksa Lagi</button>
            <button class="btn-submit" style="width:auto;margin:0" onclick="finishSimulation()">Ya, Selesai</button>
        </div>
    </div>
</div>

<script>
    const questions = [
        {
            text: "Berapakah hasil dari 5 × 6?",
            options: ["11", "25", "30", "35"],
            answer: null
        },
        {
            text: "Hasil dari 100 ÷ 4 adalah ...",
            options: ["20", "25", "30", "40"],
            answer: null
        },
        {
            text: "Berapakah hasil dari 12 + 18?",
            options: ["28", "29", "30", "32"],
            answer: null
        },
        {
            text: "Bangun datar yang memiliki tiga sisi disebut ...",
            options: ["Persegi", "Segitiga", "Lingkaran", "Persegi panjang"],
            answer: null
        },
        {
            text: "Hasil dari 9 × 9 adalah ...",
            options: ["72", "81", "89", "99"],
            answer: null
        }
    ];

    let current = 0;
    let flagged = [];
    let remainingSeconds = 30 * 60;
    let timerInterval;

    function renderQuestion() {
        const q = questions[current];

        document.getElementById("questionNumber").textContent =
            `Soal Nomor ${current + 1}`;

        document.getElementById("questionText").textContent = q.text;

        document.getElementById("options").innerHTML = q.options.map((option, index) => `
            <label class="option ${q.answer === index ? 'selected' : ''}">
                <input type="radio" name="answer" value="${index}"
                    ${q.answer === index ? 'checked' : ''}
                    onchange="selectAnswer(${index})">
                <span>${String.fromCharCode(65 + index)}. ${option}</span>
            </label>
        `).join("");

        document.getElementById("previousBtn").disabled = current === 0;
        document.getElementById("nextBtn").disabled = current === questions.length - 1;

        document.getElementById("flagBtn").textContent =
            flagged.includes(current) ? "⚑ Batalkan Ragu-ragu" : "⚑ Ragu-ragu";

        renderNumbers();
        updateSummary();
    }

    function selectAnswer(index) {
        questions[current].answer = index;
        renderQuestion();
    }

    function previousQuestion() {
        if (current > 0) {
            current--;
            renderQuestion();
        }
    }

    function nextQuestion() {
        if (current < questions.length - 1) {
            current++;
            renderQuestion();
        }
    }

    function toggleFlag() {
        if (flagged.includes(current)) {
            flagged = flagged.filter(item => item !== current);
        } else {
            flagged.push(current);
        }
        renderQuestion();
    }

    function renderNumbers() {
        document.getElementById("questionNumbers").innerHTML =
            questions.map((q, index) => {
                let status = q.answer !== null ? "answered" : "";
                if (flagged.includes(index)) status = "flagged";

                return `
                    <button class="number-btn ${status} ${current === index ? 'current' : ''}"
                        onclick="goToQuestion(${index})">
                        ${index + 1}
                    </button>
                `;
            }).join("");
    }

    function goToQuestion(index) {
        current = index;
        renderQuestion();
    }

    function updateSummary() {
        const answered = questions.filter(q => q.answer !== null).length;

        document.getElementById("totalQuestions").textContent = questions.length;
        document.getElementById("answeredCount").textContent = answered;
        document.getElementById("unansweredCount").textContent = questions.length - answered;
        document.getElementById("flaggedCount").textContent = flagged.length;
        document.getElementById("progressBar").style.width =
            `${answered / questions.length * 100}%`;
    }

    function updateTimer() {
        const minutes = Math.floor(remainingSeconds / 60);
        const seconds = remainingSeconds % 60;

        document.getElementById("timer").textContent =
            `${String(minutes).padStart(2, "0")}:${String(seconds).padStart(2, "0")}`;

        if (remainingSeconds <= 0) {
            clearInterval(timerInterval);
            openSubmitModal();
            return;
        }

        remainingSeconds--;
    }

    function openSubmitModal() {
        const unanswered = questions.filter(q => q.answer === null).length;

        document.getElementById("submitMessage").textContent =
            unanswered > 0
            ? `Masih ada ${unanswered} soal yang belum dijawab. Ini hanya simulasi dan tidak akan mengirim jawaban ke server.`
            : "Semua soal sudah dijawab. Ini hanya simulasi dan tidak akan mengirim jawaban ke server.";

        document.getElementById("submitModal").classList.add("show");
    }

    function closeSubmitModal() {
        document.getElementById("submitModal").classList.remove("show");
    }

    function finishSimulation() {
        clearInterval(timerInterval);
        document.getElementById("submitModal").classList.remove("show");
        alert("Simulasi pengerjaan ujian selesai. Jawaban tidak disimpan ke database.");
    }

    renderQuestion();
    updateTimer();
    timerInterval = setInterval(updateTimer, 1000);
</script>

</body>
</html>
