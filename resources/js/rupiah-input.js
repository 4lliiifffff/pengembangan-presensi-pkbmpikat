/**
 * Global Rupiah Input Formatter (Format: Rp. 5.000.000)
 * Otomatis memformat input dengan atribut [data-rupiah-input] saat dimuat,
 * diketik, atau ditempel, dan mengembalikan angka murni saat form dikirim.
 */

export function parseRupiahDigits(rawValue) {
    if (rawValue === null || rawValue === undefined) {
        return '';
    }
    const str = String(rawValue).trim();
    if (str === '') {
        return '';
    }
    // Jika nilai awal datang dari DB decimal seperti "25000.00", buang bagian desimal .00
    const normalized = /^\d+\.\d{1,2}$/.test(str) ? str.split('.')[0] : str;
    const digits = normalized.replace(/\D+/g, '');
    if (digits === '') {
        return '';
    }
    return digits.replace(/^0+(?=\d)/, '');
}

export function formatRupiah(rawValue) {
    const digits = parseRupiahDigits(rawValue);
    if (digits === '') {
        return '';
    }
    const formatted = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    return `Rp. ${formatted}`;
}

function attachRupiahInput(input) {
    if (!input || input.dataset.rupiahBound === '1') {
        return;
    }
    input.dataset.rupiahBound = '1';

    // Format nilai awal
    if (input.value !== '') {
        input.value = formatRupiah(input.value);
    }

    input.addEventListener('input', () => {
        const digits = parseRupiahDigits(input.value);
        input.value = digits === '' ? '' : formatRupiah(digits);
    });

    input.addEventListener('blur', () => {
        const digits = parseRupiahDigits(input.value);
        input.value = digits === '' ? '' : formatRupiah(digits);
    });

    const form = input.closest('form');
    if (form && form.dataset.rupiahFormBound !== '1') {
        form.dataset.rupiahFormBound = '1';
        form.addEventListener('submit', () => {
            form.querySelectorAll('input[data-rupiah-input]').forEach((el) => {
                const digits = parseRupiahDigits(el.value);
                el.value = digits;
            });
        });
    }
}

export function initRupiahInputs(root = document) {
    root.querySelectorAll('input[data-rupiah-input]').forEach(attachRupiahInput);
}

if (typeof window !== 'undefined') {
    window.formatRupiah = formatRupiah;
    window.parseRupiahDigits = parseRupiahDigits;
    window.initRupiahInputs = initRupiahInputs;

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => initRupiahInputs());
    } else {
        initRupiahInputs();
    }
}
