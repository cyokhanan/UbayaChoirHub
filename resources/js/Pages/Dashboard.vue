<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TrendChart from '@/Components/TrendChart.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { angka, daftarLagu, ikonTren, kelasTren, tanggal, JENIS_LATIHAN } from '@/utils/format';

const props = defineProps({
    userRole: String,
    anggotaInfo: Object,
    periodeAktif: Object,
    jenisSuaraList: Array,
    daftarPertemuan: Array,
    filters: Object,
    panels: Array,
    jadwalMendatang: Array,
});

const isPelatih = computed(() => props.userRole === 'pelatih');
const namaDepan = computed(() => {
    const n = (props.anggotaInfo?.nama ?? '').split(' ')[0] ?? '';
    return n.charAt(0).toUpperCase() + n.slice(1).toLowerCase();
});
const dari = ref(props.filters?.dari ?? null);
const sampai = ref(props.filters?.sampai ?? null);
watch(() => props.filters, (val) => {
    dari.value = val?.dari ?? null;
    sampai.value = val?.sampai ?? null;
});

const terapkanFilter = (extra = {}) => {
    const params = {};
    if (isPelatih.value) {
        const target = extra.target ?? props.filters?.target ?? 'tim';
        params.target = target;
        const js = target === 'sectional' ? (extra.jenis_suara_id ?? props.filters?.jenis_suara_id) : null;
        if (js) params.jenis_suara_id = js;
    }
    const d = extra.dari ?? dari.value;
    const s = extra.sampai ?? sampai.value;
    if (d) params.dari = d;
    if (s) params.sampai = s;
    router.get(route('dashboard'), params, { preserveState: true, preserveScroll: true });
};

const preset = (jumlah) => {
    if (!props.daftarPertemuan?.length) return;
    const maxP = props.daftarPertemuan[props.daftarPertemuan.length - 1];
    const minP = props.daftarPertemuan[0];
    dari.value = jumlah === null ? minP : Math.max(minP, maxP - jumlah + 1);
    sampai.value = maxP;
    terapkanFilter({ dari: dari.value, sampai: sampai.value });
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-zinc-100">
                        {{ isPelatih ? 'Dashboard Pelatih' : `Halo, ${namaDepan}` }}
                    </h2>
                    <p class="mt-0.5 text-sm text-zinc-400">
                        <template v-if="periodeAktif">Periode berjalan: <span class="text-zinc-200">{{ periodeAktif.nama_periode }}</span></template>
                        <template v-else>Belum ada periode evaluasi yang berjalan.</template>
                    </p>
                </div>
                <div v-if="isPelatih" class="flex gap-2">
                    <Link :href="route('laporan.index')" class="btn-secondary">Laporan</Link>
                    <Link :href="route('evaluasi.index')" class="btn-primary">+ Input Evaluasi</Link>
                </div>
                <div v-else-if="anggotaInfo?.suara" class="flex items-center gap-2">
                    <span class="badge bg-violet-500/15 text-violet-300">Suara {{ anggotaInfo.suara }}</span>
                    <span class="badge" :class="anggotaInfo.status_aktif === 'aktif' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-zinc-700/60 text-zinc-300'">
                        {{ anggotaInfo.status_aktif === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                    </span>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- Anggota tanpa data suara -->
                <div v-if="!isPelatih && !anggotaInfo?.suara" class="rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-200">
                    Data keanggotaan Anda (jenis suara & NRP) belum dilengkapi pelatih, sehingga grafik sectional belum dapat ditampilkan. Grafik tim tetap tersedia di bawah.
                </div>

                <div v-if="!periodeAktif" class="card text-center text-sm text-zinc-400">
                    <p>Belum ada periode evaluasi berstatus <b class="text-zinc-200">berjalan</b>.</p>
                    <Link v-if="isPelatih" :href="route('periode.index')" class="btn-primary mt-4">Kelola Periode</Link>
                </div>

                <template v-else>
                    <!-- Filter -->
                    <div class="flex flex-col gap-3 rounded-xl border border-zinc-800 bg-zinc-900/60 p-4 lg:flex-row lg:items-center lg:justify-between">
                        <div v-if="isPelatih" class="flex flex-wrap items-center gap-2">
                            <span class="mr-1 text-xs uppercase tracking-wider text-zinc-500">Target</span>
                            <button type="button" @click="terapkanFilter({ target: 'tim' })" :class="filters.target === 'tim' ? 'chip-on' : 'chip-off'">Tim</button>
                            <button
                                v-for="s in jenisSuaraList" :key="s.id" type="button"
                                @click="terapkanFilter({ target: 'sectional', jenis_suara_id: s.id })"
                                :class="filters.target === 'sectional' && filters.jenis_suara_id === s.id ? 'chip-on' : 'chip-off'"
                            >
                                {{ s.nama_suara }} ({{ s.singkatan }})
                            </button>
                        </div>
                        <p v-else class="text-sm text-zinc-400">
                            Grafik tren <b class="text-zinc-200">Tim</b> dan <b class="text-zinc-200">{{ anggotaInfo?.suara ?? 'suara Anda' }}</b> ditampilkan otomatis (hanya baca).
                        </p>

                        <div v-if="daftarPertemuan?.length" class="flex flex-wrap items-center gap-2">
                            <span class="text-xs uppercase tracking-wider text-zinc-500">Pertemuan</span>
                            <select v-model.number="dari" @change="terapkanFilter()" class="field w-auto py-1 text-xs">
                                <option v-for="p in daftarPertemuan" :key="'d' + p" :value="p">P{{ p }}</option>
                            </select>
                            <span class="text-xs text-zinc-500">s/d</span>
                            <select v-model.number="sampai" @change="terapkanFilter()" class="field w-auto py-1 text-xs">
                                <option v-for="p in daftarPertemuan" :key="'s' + p" :value="p">P{{ p }}</option>
                            </select>
                            <button type="button" class="btn-ghost" @click="preset(10)">10 terakhir</button>
                            <button type="button" class="btn-ghost" @click="preset(20)">20 terakhir</button>
                            <button type="button" class="btn-ghost" @click="preset(null)">Semua</button>
                        </div>
                    </div>

                    <!-- Panel per target -->
                    <section v-for="panel in panels" :key="panel.key" class="space-y-4">
                        <h3 v-if="panels.length > 1" class="flex items-center gap-2 text-base font-semibold text-zinc-100">
                            <span class="h-4 w-1 rounded bg-violet-500"></span> {{ panel.label }}
                        </h3>
                        <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                            <div class="card p-5">
                                <p class="text-xs uppercase tracking-wider text-zinc-500">Sesi pada rentang</p>
                                <p class="mt-2 text-3xl font-semibold text-zinc-100">{{ panel.stats.totalSesi }}</p>
                            </div>
                            <div class="card p-5">
                                <p class="text-xs uppercase tracking-wider text-zinc-500">Sesi dievaluasi</p>
                                <p class="mt-2 text-3xl font-semibold text-sky-300">{{ panel.stats.sesiDievaluasi }}</p>
                            </div>
                            <div class="card p-5">
                                <p class="text-xs uppercase tracking-wider text-zinc-500">Rata-rata WMA</p>
                                <p class="mt-2 text-3xl font-semibold text-emerald-300">{{ angka(panel.stats.rataWma) }}</p>
                            </div>
                            <div class="card p-5">
                                <p class="text-xs uppercase tracking-wider text-zinc-500">Peringatan dini</p>
                                <p class="mt-2 text-3xl font-semibold text-amber-300">{{ panel.stats.totalPeringatan }}</p>
                            </div>
                        </div>

                        <div class="card">
                            <h4 class="card-title mb-4">Tren Nilai WMA {{ panel.label }} per Kriteria</h4>
                            <TrendChart v-if="panel.chartData.labels.length" :chart-data="panel.chartData" />
                            <p v-else class="py-10 text-center text-sm text-zinc-500">Belum ada jadwal pada rentang ini.</p>
                        </div>

                        <div class="card">
                            <h4 class="card-title mb-4">Peringatan Dini &amp; Rekomendasi Latihan ({{ panel.label }})</h4>
                            <p v-if="!panel.peringatanTerbaru.length" class="text-sm text-zinc-400">
                                Tidak ada peringatan dini untuk {{ panel.label }} pada rentang ini. 🎉
                            </p>
                            <div v-else class="space-y-3">
                                <div v-for="item in panel.peringatanTerbaru" :key="item.id" class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-4">
                                    <div class="flex flex-col justify-between gap-2 md:flex-row md:items-center">
                                        <p class="text-sm font-medium text-zinc-100">
                                            <span class="text-violet-300">{{ item.kode }}</span> {{ item.kriteria }}
                                            <span class="ml-1 text-xs text-zinc-500">{{ item.pertemuan }} · {{ tanggal(item.tanggal) }}</span>
                                        </p>
                                        <div class="flex items-center gap-2">
                                            <span class="text-sm font-semibold" :class="item.nilai_wma < item.standar ? 'text-red-300' : 'text-zinc-200'">
                                                WMA {{ angka(item.nilai_wma) }}
                                            </span>
                                            <span class="text-xs text-zinc-500">/ min {{ item.standar }}</span>
                                            <span class="badge" :class="kelasTren(item.status_tren)">{{ ikonTren(item.status_tren) }} {{ item.status_tren }}</span>
                                        </div>
                                    </div>
                                    <ul v-if="item.rekomendasi.length" class="mt-2 space-y-1">
                                        <li v-for="r in item.rekomendasi" :key="r.kode" class="text-xs text-zinc-400">
                                            <span class="font-semibold text-violet-300">{{ r.kode }} · {{ r.judul }}</span>
                                            <span v-if="r.detail"> — {{ r.detail }}</span>
                                        </li>
                                    </ul>
                                    <p v-else class="mt-2 text-xs text-zinc-500">
                                        Belum ada aturan rekomendasi yang cocok dengan kondisi ini.
                                        <Link v-if="isPelatih" :href="route('aturan.index')" class="text-violet-300 hover:underline">Tambah aturan</Link>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- Jadwal mendatang -->
                    <div class="card">
                        <h4 class="card-title mb-4">Jadwal Latihan Mendatang</h4>
                        <p v-if="!jadwalMendatang.length" class="text-sm text-zinc-400">Belum ada jadwal mendatang pada periode ini.</p>
                        <div v-else class="grid gap-3 md:grid-cols-2 lg:grid-cols-3">
                            <div v-for="j in jadwalMendatang" :key="j.id" class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-4">
                                <div class="flex items-center justify-between">
                                    <span class="text-sm font-semibold text-zinc-100">P{{ j.pertemuan_ke }}</span>
                                    <span class="badge bg-zinc-800 text-zinc-300">{{ JENIS_LATIHAN[j.jenis_latihan] }}</span>
                                </div>
                                <p class="mt-1 text-sm text-zinc-300">{{ tanggal(j.tanggal, true) }} · {{ j.jam }}</p>
                                <p class="text-xs text-zinc-500">{{ j.lokasi }}</p>
                                <ul class="mt-2 space-y-0.5">
                                    <li v-for="lagu in daftarLagu(j.materi_lagu)" :key="lagu" class="text-xs text-violet-300">♪ {{ lagu }}</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
