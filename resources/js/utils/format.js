const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
const HARI = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];

/** "2026-06-22" → "Sen, 22 Jun 2026" */
export function tanggal(iso, denganHari = false) {
    if (!iso) return '-';
    const [y, m, d] = String(iso).slice(0, 10).split('-').map(Number);
    const dt = new Date(y, m - 1, d);
    const teks = `${d} ${BULAN[m - 1]} ${y}`;
    return denganHari ? `${HARI[dt.getDay()]}, ${teks}` : teks;
}

export function angka(v, digit = 2) {
    if (v === null || v === undefined || v === '') return '-';
    return Number(v).toLocaleString('id-ID', { minimumFractionDigits: digit, maximumFractionDigits: digit });
}

export function kelasTren(tren) {
    return {
        naik: 'bg-emerald-500/15 text-emerald-300',
        stabil: 'bg-zinc-700/60 text-zinc-300',
        menurun: 'bg-red-500/15 text-red-300',
    }[tren] ?? 'bg-zinc-700/60 text-zinc-300';
}

export function ikonTren(tren) {
    return { naik: '▲', stabil: '▬', menurun: '▼' }[tren] ?? '';
}

export const JENIS_LATIHAN = {
    rutin: 'Rutin',
    sectional: 'Sectional',
    intensif: 'Intensif',
};

/** "Lagu A - Arr; Lagu B - Arr" → ['Lagu A - Arr', 'Lagu B - Arr'] */
export function daftarLagu(materi) {
    return String(materi ?? '')
        .split(';')
        .map((s) => s.trim())
        .filter(Boolean);
}
