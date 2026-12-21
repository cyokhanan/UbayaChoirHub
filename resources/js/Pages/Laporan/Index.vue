<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import TrendChart from '@/Components/TrendChart.vue';
import { Head, router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { angka, daftarLagu, tanggal } from '@/utils/format';

const props = defineProps({
    periodeList: Array,
    periode: Object,
    jenisSuaraList: Array,
    kriteriaList: Array,
    target: String,
    labelTarget: String,
    statistik: Object,
    tabel: Array,
    ringkasanTarget: Array,
    peringatan: Array,
    rekomendasi: Array,
    dicetakOleh: String,
    dicetakPada: String,
});

const WARNA = ['#7c3aed', '#16a34a', '#2563eb', '#d97706', '#dc2626'];
const muat = (params) => router.get(route('laporan.index'), { periode: props.periode?.id, target: props.target, ...params });

const chartData = computed(() => ({
    labels: (props.tabel ?? []).map((r) => `P${r.pertemuan_ke}`),
    datasets: props.kriteriaList.map((k, i) => ({
        label: k.kode_kriteria,
        nama: k.nama_kriteria,
        standar: Number(k.standar_minimum),
        data: (props.tabel ?? []).map((r) => r.nilai[k.kode_kriteria]?.wma ?? null),
        borderColor: WARNA[i % WARNA.length],
        backgroundColor: WARNA[i % WARNA.length],
        tension: 0.3,
        spanGaps: true,
    })),
}));

const TREN = { naik: '▲', stabil: '▬', menurun: '▼' };
const cetak = () => window.print();

// ---------- Ekspor Excel (dibuat di browser dengan ExcelJS)
const mengekspor = ref(false);
const unduhExcel = async () => {
    mengekspor.value = true;
    try {
        const { default: ExcelJS } = await import('exceljs');
        const wb = new ExcelJS.Workbook();
        wb.creator = 'UbayaChoirHub';
        wb.created = new Date();
        const kepala = (ws) => {
            ws.getRow(1).font = { bold: true, color: { argb: 'FFFFFFFF' } };
            ws.getRow(1).fill = { type: 'pattern', pattern: 'solid', fgColor: { argb: 'FF6D28D9' } };
            ws.views = [{ state: 'frozen', ySplit: 1 }];
        };
        const kode = props.kriteriaList.map((k) => k.kode_kriteria);

        const s1 = wb.addWorksheet('Ringkasan');
        s1.columns = [{ width: 32 }, { width: 50 }];
        [
            ['Laporan Evaluasi Periode', props.periode.nama_periode],
            ['Rentang', `${props.periode.tanggal_mulai} s/d ${props.periode.tanggal_selesai}`],
            ['Target laporan', props.labelTarget],
            ['Jumlah sesi WMA (n)', props.periode.jumlah_sesi_wma],
            ['Jumlah jadwal', props.statistik.jadwal],
            ['Sesi dievaluasi (target)', props.statistik.sesi_dievaluasi],
            ['Total evaluasi (semua target)', props.statistik.jumlah_evaluasi],
            ['Rata-rata WMA (target)', props.statistik.rata_wma_target],
            ['Peringatan dini (target)', props.statistik.peringatan_target],
            ['Rekomendasi terpicu (target)', props.statistik.rekomendasi_target],
            ['Dicetak oleh', `${props.dicetakOleh} — ${props.dicetakPada}`],
        ].forEach((r) => s1.addRow(r));
        s1.getColumn(1).font = { bold: true };
        s1.addRow([]);
        const h = s1.addRow(['Target', 'Rata-rata WMA', 'Peringatan', ...kode.map((k) => `${k} (WMA akhir)`)]);
        h.font = { bold: true };
        props.ringkasanTarget.forEach((t) => s1.addRow([t.label, t.rata_wma, t.peringatan, ...kode.map((k) => t.wma_akhir[k]?.wma ?? null)]));

        const s2 = wb.addWorksheet(`WMA ${props.labelTarget}`);
        s2.columns = [
            { header: 'Pertemuan', key: 'p', width: 11 },
            { header: 'Tanggal', key: 't', width: 12 },
            { header: 'Materi', key: 'm', width: 28 },
            ...kode.flatMap((k) => [
                { header: `${k} WMA`, key: `${k}w`, width: 10 },
                { header: `${k} Tren`, key: `${k}t`, width: 10 },
                { header: `${k} Peringatan`, key: `${k}p`, width: 13 },
            ]),
        ];
        props.tabel.forEach((r) => {
            const row = { p: `P${r.pertemuan_ke}`, t: r.tanggal, m: daftarLagu(r.materi_lagu).join('\n') };
            kode.forEach((k) => {
                row[`${k}w`] = r.nilai[k]?.wma ?? null;
                row[`${k}t`] = r.nilai[k]?.tren ?? null;
                row[`${k}p`] = r.nilai[k] ? (r.nilai[k].peringatan ? 'Ya' : 'Tidak') : null;
            });
            s2.addRow(row);
        });
        s2.getColumn('m').alignment = { wrapText: true, vertical: 'top' };
        s2.getColumn('m').width = 48;
        kepala(s2);

        const s3 = wb.addWorksheet('Peringatan Dini');
        s3.columns = [
            { header: 'Pertemuan', key: 'p', width: 11 }, { header: 'Tanggal', key: 't', width: 12 },
            { header: 'Kriteria', key: 'k', width: 10 }, { header: 'WMA', key: 'w', width: 9 },
            { header: 'Tren', key: 'tr', width: 10 }, { header: 'Aturan terpicu', key: 'r', width: 30 },
        ];
        props.peringatan.forEach((x) => s3.addRow({ p: `P${x.pertemuan_ke}`, t: x.tanggal, k: x.kriteria, w: x.wma, tr: x.tren, r: x.rekomendasi.join(', ') }));
        kepala(s3);

        const s4 = wb.addWorksheet('Rekomendasi');
        s4.columns = [
            { header: 'Kode', key: 'k', width: 8 }, { header: 'Rekomendasi', key: 'j', width: 40 },
            { header: 'Detail latihan', key: 'd', width: 80 }, { header: 'Frekuensi', key: 'n', width: 10 },
        ];
        props.rekomendasi.forEach((x) => s4.addRow({ k: x.kode, j: x.judul, d: x.detail, n: x.jumlah }));
        kepala(s4);

        const buf = await wb.xlsx.writeBuffer();
        const url = URL.createObjectURL(new Blob([buf], { type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' }));
        const a = document.createElement('a');
        a.href = url;
        a.download = `Laporan ${props.periode.nama_periode} - ${props.labelTarget}.xlsx`.replace(/[^\w\s.-]/g, '');
        a.click();
        URL.revokeObjectURL(url);
    } finally {
        mengekspor.value = false;
    }
};
</script>

<template>
    <Head title="Laporan Evaluasi" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-100">Laporan Evaluasi Periode</h2>
                    <p class="text-sm text-zinc-400">Cetak ke PDF untuk dokumentasi dan lampiran, atau unduh data mentah dalam Excel.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <select :value="periode?.id" @change="muat({ periode: $event.target.value })" class="field w-auto">
                        <option v-for="p in periodeList" :key="p.id" :value="p.id">{{ p.nama_periode }}</option>
                    </select>
                    <select :value="target" @change="muat({ target: $event.target.value })" class="field w-auto">
                        <option value="tim">Tim</option>
                        <option v-for="s in jenisSuaraList" :key="s.id" :value="s.singkatan">{{ s.nama_suara }}</option>
                    </select>
                    <button type="button" class="btn-secondary" :disabled="!periode || mengekspor" @click="unduhExcel">
                        {{ mengekspor ? 'Menyiapkan…' : 'Unduh Excel' }}
                    </button>
                    <button type="button" class="btn-primary" :disabled="!periode" @click="cetak">Cetak / PDF</button>
                </div>
            </div>
        </template>

        <div class="py-8 print:py-0">
            <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8 print:max-w-none print:px-0">
                <div v-if="!periode" class="card text-center text-sm text-zinc-400">Belum ada periode evaluasi.</div>

                <!-- Lembar laporan (tampil seperti kertas) -->
                <article v-else id="lembar-laporan" class="rounded-xl bg-white p-10 text-zinc-900 shadow-2xl print:rounded-none print:p-0 print:shadow-none">
                    <header class="flex items-start justify-between border-b-2 border-violet-700 pb-5">
                        <div class="flex items-center gap-3">
                            <ApplicationLogo class="h-12 w-12" />
                            <div>
                                <p class="text-lg font-bold leading-tight">UbayaChoirHub</p>
                                <p class="text-xs text-zinc-500">UKM Paduan Suara Universitas Surabaya</p>
                            </div>
                        </div>
                        <div class="text-right text-xs text-zinc-500">
                            <p>Dicetak: {{ dicetakPada }}</p>
                            <p>Oleh: {{ dicetakOleh }}</p>
                        </div>
                    </header>

                    <h1 class="mt-6 text-2xl font-bold">Laporan Evaluasi Performa — {{ labelTarget }}</h1>
                    <p class="mt-1 text-sm text-zinc-600">
                        {{ periode.nama_periode }} · {{ tanggal(periode.tanggal_mulai) }} – {{ tanggal(periode.tanggal_selesai) }} ·
                        WMA {{ periode.jumlah_sesi_wma }} sesi terakhir
                    </p>

                    <section class="mt-6 grid grid-cols-3 gap-3 sm:grid-cols-6">
                        <div class="rounded-lg bg-zinc-100 p-3"><p class="text-[10px] uppercase text-zinc-500">Jadwal</p><p class="text-xl font-bold">{{ statistik.jadwal }}</p></div>
                        <div class="rounded-lg bg-zinc-100 p-3"><p class="text-[10px] uppercase text-zinc-500">Sesi dievaluasi</p><p class="text-xl font-bold">{{ statistik.sesi_dievaluasi }}</p></div>
                        <div class="rounded-lg bg-zinc-100 p-3"><p class="text-[10px] uppercase text-zinc-500">Total evaluasi</p><p class="text-xl font-bold">{{ statistik.jumlah_evaluasi }}</p></div>
                        <div class="rounded-lg bg-zinc-100 p-3"><p class="text-[10px] uppercase text-zinc-500">Rata² WMA</p><p class="text-xl font-bold">{{ angka(statistik.rata_wma_target) }}</p></div>
                        <div class="rounded-lg bg-amber-50 p-3"><p class="text-[10px] uppercase text-amber-700">Peringatan</p><p class="text-xl font-bold text-amber-700">{{ statistik.peringatan_target }}</p></div>
                        <div class="rounded-lg bg-violet-50 p-3"><p class="text-[10px] uppercase text-violet-700">Rekomendasi</p><p class="text-xl font-bold text-violet-700">{{ statistik.rekomendasi_target }}</p></div>
                    </section>

                    <section class="mt-8 break-inside-avoid">
                        <h2 class="text-base font-bold">1. Grafik Tren WMA {{ labelTarget }}</h2>
                        <div class="mt-3 rounded-lg border border-zinc-200 p-4">
                            <TrendChart v-if="tabel.length" :chart-data="chartData" print height="h-64" />
                            <p v-else class="py-8 text-center text-sm text-zinc-500">Belum ada data evaluasi.</p>
                        </div>
                    </section>

                    <section class="mt-8 break-inside-avoid">
                        <h2 class="text-base font-bold">2. Ringkasan Seluruh Target (WMA pertemuan terakhir)</h2>
                        <table class="mt-3 w-full border-collapse text-xs">
                            <thead>
                                <tr class="bg-zinc-100 text-left">
                                    <th class="border border-zinc-200 px-2 py-1.5">Target</th>
                                    <th v-for="k in kriteriaList" :key="'rh' + k.id" class="border border-zinc-200 px-2 py-1.5 text-center">{{ k.kode_kriteria }}</th>
                                    <th class="border border-zinc-200 px-2 py-1.5 text-center">Rata² WMA</th>
                                    <th class="border border-zinc-200 px-2 py-1.5 text-center">Peringatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="t in ringkasanTarget" :key="t.label">
                                    <td class="border border-zinc-200 px-2 py-1.5 font-semibold">{{ t.label }}</td>
                                    <td v-for="k in kriteriaList" :key="t.label + k.id" class="border border-zinc-200 px-2 py-1.5 text-center tabular-nums"
                                        :class="t.wma_akhir[k.kode_kriteria] && t.wma_akhir[k.kode_kriteria].wma < Number(k.standar_minimum) ? 'font-semibold text-red-600' : ''">
                                        <template v-if="t.wma_akhir[k.kode_kriteria]">{{ angka(t.wma_akhir[k.kode_kriteria].wma) }} {{ TREN[t.wma_akhir[k.kode_kriteria].tren] }}</template>
                                        <template v-else>-</template>
                                    </td>
                                    <td class="border border-zinc-200 px-2 py-1.5 text-center tabular-nums">{{ angka(t.rata_wma) }}</td>
                                    <td class="border border-zinc-200 px-2 py-1.5 text-center">{{ t.peringatan }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="mt-1 text-[10px] text-zinc-500">▲ naik · ▬ stabil · ▼ menurun · merah = di bawah standar minimum ({{ kriteriaList.map((k) => `${k.kode_kriteria} ${Number(k.standar_minimum)}`).join(', ') }})</p>
                    </section>

                    <section class="mt-8">
                        <h2 class="text-base font-bold">3. Tabel WMA per Pertemuan — {{ labelTarget }}</h2>
                        <table class="mt-3 w-full border-collapse text-[11px]">
                            <thead>
                                <tr class="bg-zinc-100 text-left">
                                    <th class="border border-zinc-200 px-2 py-1">Sesi</th>
                                    <th class="border border-zinc-200 px-2 py-1">Tanggal</th>
                                    <th v-for="k in kriteriaList" :key="'th' + k.id" class="border border-zinc-200 px-2 py-1 text-center">{{ k.kode_kriteria }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="r in tabel" :key="r.pertemuan_ke" class="break-inside-avoid">
                                    <td class="border border-zinc-200 px-2 py-1 font-semibold">P{{ r.pertemuan_ke }}</td>
                                    <td class="border border-zinc-200 px-2 py-1 whitespace-nowrap">{{ tanggal(r.tanggal) }}</td>
                                    <td v-for="k in kriteriaList" :key="r.pertemuan_ke + k.kode_kriteria" class="border border-zinc-200 px-2 py-1 text-center tabular-nums"
                                        :class="r.nilai[k.kode_kriteria]?.peringatan ? 'bg-amber-50 text-amber-800' : ''">
                                        <template v-if="r.nilai[k.kode_kriteria]">{{ angka(r.nilai[k.kode_kriteria].wma) }} {{ TREN[r.nilai[k.kode_kriteria].tren] }}</template>
                                        <template v-else>-</template>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p class="mt-1 text-[10px] text-zinc-500">Sel berwarna = peringatan dini (tren menurun atau WMA di bawah standar).</p>
                    </section>

                    <section class="mt-8 break-inside-avoid">
                        <h2 class="text-base font-bold">4. Rekomendasi Latihan (Forward Chaining)</h2>
                        <p v-if="!rekomendasi.length" class="mt-2 text-sm text-zinc-500">Tidak ada aturan yang terpicu.</p>
                        <table v-else class="mt-3 w-full border-collapse text-xs">
                            <thead>
                                <tr class="bg-zinc-100 text-left">
                                    <th class="border border-zinc-200 px-2 py-1.5">Kode</th>
                                    <th class="border border-zinc-200 px-2 py-1.5">Rekomendasi &amp; detail latihan</th>
                                    <th class="border border-zinc-200 px-2 py-1.5 text-center">Terpicu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="r in rekomendasi" :key="r.kode">
                                    <td class="border border-zinc-200 px-2 py-1.5 font-mono font-semibold">{{ r.kode }}</td>
                                    <td class="border border-zinc-200 px-2 py-1.5"><b>{{ r.judul }}</b><br /><span class="text-zinc-600">{{ r.detail }}</span></td>
                                    <td class="border border-zinc-200 px-2 py-1.5 text-center">{{ r.jumlah }}×</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>

                    <section class="mt-8">
                        <h2 class="text-base font-bold">5. Daftar Peringatan Dini — {{ labelTarget }}</h2>
                        <p v-if="!peringatan.length" class="mt-2 text-sm text-zinc-500">Tidak ada peringatan dini.</p>
                        <table v-else class="mt-3 w-full border-collapse text-[11px]">
                            <thead>
                                <tr class="bg-zinc-100 text-left">
                                    <th class="border border-zinc-200 px-2 py-1">Sesi</th>
                                    <th class="border border-zinc-200 px-2 py-1">Tanggal</th>
                                    <th class="border border-zinc-200 px-2 py-1">Kriteria</th>
                                    <th class="border border-zinc-200 px-2 py-1 text-center">WMA</th>
                                    <th class="border border-zinc-200 px-2 py-1">Tren</th>
                                    <th class="border border-zinc-200 px-2 py-1">Aturan terpicu</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(x, i) in peringatan" :key="i" class="break-inside-avoid">
                                    <td class="border border-zinc-200 px-2 py-1">P{{ x.pertemuan_ke }}</td>
                                    <td class="border border-zinc-200 px-2 py-1 whitespace-nowrap">{{ tanggal(x.tanggal) }}</td>
                                    <td class="border border-zinc-200 px-2 py-1 font-semibold">{{ x.kriteria }}</td>
                                    <td class="border border-zinc-200 px-2 py-1 text-center tabular-nums">{{ angka(x.wma) }}</td>
                                    <td class="border border-zinc-200 px-2 py-1">{{ x.tren }}</td>
                                    <td class="border border-zinc-200 px-2 py-1 font-mono">{{ x.rekomendasi.join(', ') || '-' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </section>

                    <footer class="mt-10 flex justify-between border-t border-zinc-200 pt-4 text-[10px] text-zinc-500">
                        <span>WMA = Σ(Xi × i) / Σi, bobot terbesar pada sesi terbaru. Tren berubah bila selisih WMA &gt; 0,5.</span>
                        <span>UbayaChoirHub</span>
                    </footer>
                </article>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style>
@media print {
    @page {
        size: A4;
        margin: 14mm;
    }
    html,
    body {
        background: #fff !important;
        color-scheme: light;
    }
    #app > div,
    main {
        background: #fff !important;
    }
    #lembar-laporan {
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>
