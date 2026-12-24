/* Native Unicode + LaTeX/mhchem toolbar helper (Rules R76) */
(function () {
    'use strict';

    const SYMBOLS = ['α', 'β', 'Δ', 'θ', 'μ', 'π', 'Ω', '±', '×', '÷', '≤', '≥', '∞', '°', '♂', '♀'];
    const TEMPLATES = [
        { label: 'Pecahan', code: '\\( \\frac{a}{b} \\)' },
        { label: 'Akar', code: '\\( \\sqrt{x} \\)' },
        { label: 'Pangkat', code: '\\( x^{2} \\)' },
        { label: 'Indeks', code: '\\( x_{i} \\)' },
        { label: 'Integral', code: '\\( \\int_{a}^{b} f(x)\\,dx \\)' },
        { label: 'Sigma', code: '\\( \\sum_{i=1}^{n} x_i \\)' },
        { label: 'Vektor', code: '\\( \\vec{v} \\)' },
        { label: 'Matriks', code: '\\[ \\begin{pmatrix} a & b \\\\ c & d \\end{pmatrix} \\]' },
        { label: 'Kimia', code: '\\( \\ce{H2SO4 -> 2H+ + SO4^2-} \\)' },
    ];

    function insertAtCursor(textarea, text) {
        const start = textarea.selectionStart ?? textarea.value.length;
        const end = textarea.selectionEnd ?? start;
        textarea.value = textarea.value.slice(0, start) + text + textarea.value.slice(end);
        textarea.selectionStart = textarea.selectionEnd = start + text.length;
        textarea.focus();
        textarea.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function attach(toolbarEl, textareaEl, formatSelectEl, previewEl) {
        if (!toolbarEl || !textareaEl) return;
        toolbarEl.textContent = '';

        for (const sym of SYMBOLS) {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = sym;
            b.addEventListener('click', () => insertAtCursor(textareaEl, sym));
            toolbarEl.appendChild(b);
        }
        for (const tpl of TEMPLATES) {
            const b = document.createElement('button');
            b.type = 'button';
            b.textContent = tpl.label;
            b.addEventListener('click', () => {
                if (formatSelectEl && formatSelectEl.value !== 'plain_math') {
                    formatSelectEl.value = 'plain_math';
                    formatSelectEl.dispatchEvent(new Event('change', { bubbles: true }));
                }
                insertAtCursor(textareaEl, tpl.code);
            });
            toolbarEl.appendChild(b);
        }

        if (previewEl && window.ExamMath) {
            const update = () => {
                const fmt = formatSelectEl ? formatSelectEl.value : 'plain_math';
                window.ExamMath.renderInto(previewEl, textareaEl.value, fmt);
            };
            textareaEl.addEventListener('input', update);
            if (formatSelectEl) formatSelectEl.addEventListener('change', update);
            update();
        }
    }

    window.MathEditor = { attach };
    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('[data-math-editor]').forEach(container => {
            attach(
                container.querySelector('.math-toolbar'),
                container.querySelector('textarea'),
                container.querySelector('[data-format-select]'),
                container.querySelector('.math-preview')
            );
        });
    });
})();
