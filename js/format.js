/**
 * format.js — Format input angka jadi format Rupiah (1.000.000)
 * sambil tetap mengirim nilai mentah (angka asli) ke server.
 */

// Dipasang via oninput="formatRupiahInput(this)" pada input bertipe text
function formatRupiahInput(el) {
    const cursorFromEnd = el.value.length - el.selectionStart;

    // Ambil hanya digit
    let raw = el.value.replace(/[^\d]/g, '');
    // Hilangkan nol di depan (kecuali angka itu sendiri 0)
    raw = raw.replace(/^0+(?=\d)/, '');

    if (raw === '') {
        el.value = '';
        return;
    }

    // Batas wajar 13 digit (~9.9 triliun) biar ga kebablasan
    if (raw.length > 13) raw = raw.slice(0, 13);

    const formatted = Number(raw).toLocaleString('id-ID');
    el.value = formatted;

    // Jaga posisi kursor tetap natural saat mengetik
    const newPos = Math.max(0, formatted.length - cursorFromEnd);
    try { el.setSelectionRange(newPos, newPos); } catch (e) {}
}

// Ambil nilai mentah (hanya digit) dari input yang sudah terformat
function parseRupiah(value) {
    return (value || '').toString().replace(/[^\d]/g, '');
}

// Set nilai input secara terformat (dipakai saat membuka form edit)
function setRupiahValue(el, num) {
    num = parseInt(num, 10);
    if (!num || isNaN(num) || num <= 0) {
        el.value = '';
        return;
    }
    el.value = num.toLocaleString('id-ID');
}
