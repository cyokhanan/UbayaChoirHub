<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Tooltip,
    Legend,
} from 'chart.js';
import { Line } from 'vue-chartjs';
import { computed, ref, watch } from 'vue';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend);

const props = defineProps({
    userRole: String,
    periodeAktif: Object,
    jenisSuaraList: Array,
    daftarPertemuan: Array,
    filters: Object,
    stats: Object,
    peringatanTerbaru: Array,
    chartData: Object,
});

const dari = ref(props.filters?.dari ?? null);
const sampai = ref(props.filters?.sampai ?? null);

watch(
    () => props.filters,
    (val) => {
        dari.value = val?.dari ?? null;
        sampai.value = val?.sampai ?? null;
    }
);

const semuaKriteria = computed(() =>
    (props.chartData?.datasets ?? []).map((ds) => ({
        label: ds.label,
        nama: ds.nama ?? ds.label,
        standar: ds.standar ?? 75,
        color: ds.borderColor,
    }))
);

const selectedKriteria = ref(semuaKriteria.value.map((k) => k.label));

watch(
    semuaKriteria,
    (list) => {
        if (selectedKriteria.value.length === 0 && list.length > 0) {
            selectedKriteria.value = list.map((k) => k.label);
        }
    },
    { immediate: true }
);

const toggleKriteria = (kode) => {
    if (selectedKriteria.value.includes(kode)) {
        if (selectedKriteria.value.length > 1) {
            selectedKriteria.value = selectedKriteria.value.filter((k) => k !== kode);
        }
    } else {
        selectedKriteria.value = [...selectedKriteria.value, kode];
    }
};

const lineChartRef = ref(null);

const pilihSemuaKriteria = () => {
    selectedKriteria.value = semuaKriteria.value.map((k) => k.label);

    const chart = lineChartRef.value?.chart;
    if (chart) {
        chart.data.datasets.forEach((_, index) => {
            chart.show(index);
        });
        chart.update();
    }
};

const filteredChartData = computed(() => ({
    labels: props.chartData?.labels ?? [],
    datasets: (props.chartData?.datasets ?? []).filter((ds) =>
        selectedKriteria.value.includes(ds.label)
    ),
}));

const labelTargetAktif = computed(() => {
    if (props.filters?.target === 'sectional') {
        const suara = props.jenisSuaraList?.find(
            (s) => s.id === props.filters.jenis_suara_id
        );
        return suara ? suara.nama_suara : 'Sectional';
    }
    return 'Tim';
});

const terapkanFilter = (extra = {}) => {
    const target = extra.target ?? props.filters?.target ?? 'tim';
    const jenisSuaraId =
        target === 'sectional'
            ? (extra.jenis_suara_id ?? props.filters?.jenis_suara_id)
            : null;

    const params = { target };
    if (jenisSuaraId) params.jenis_suara_id = jenisSuaraId;
    if (extra.dari ?? dari.value) params.dari = extra.dari ?? dari.value;
    if (extra.sampai ?? sampai.value) params.sampai = extra.sampai ?? sampai.value;

    router.get(route('dashboard'), params, {
        preserveState: true,
        preserveScroll: true,
    });
};

const pilihTarget = (target, jenisSuaraId = null) => {
    terapkanFilter({ target, jenis_suara_id: jenisSuaraId });
};

const pilihPresetTerakhir = (jumlah) => {
    if (!props.daftarPertemuan?.length) return;
    const maxP = props.daftarPertemuan[props.daftarPertemuan.length - 1];
    const minP = props.daftarPertemuan[0];

    if (jumlah === null) {
        dari.value = minP;
        sampai.value = maxP;
    } else {
        sampai.value = maxP;
        dari.value = Math.max(minP, maxP - jumlah + 1);
    }
    terapkanFilter({ dari: dari.value, sampai: sampai.value });
};

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
        mode: 'index',
        intersect: false,
    },
    elements: {
        point: {
            radius: 1.5,
            hoverRadius: 5,
        },
        line: {
            borderWidth: 2,
        },
    },
    plugins: {
        legend: {
            labels: { color: '#d4d4d8' },
        },
        tooltip: {
            callbacks: {
                label(context) {
                    const ds = context.dataset;
                    const val = context.parsed.y;
                    return `${ds.label} (${ds.nama ?? ds.label}): ${val}`;
                },
            },
        },
    },
    scales: {
        x: {
            ticks: {
                color: '#a1a1aa',
                maxTicksLimit: 12,
            },
            grid: { color: 'rgba(255,255,255,0.06)' },
        },
        y: {
            min: 50,
            max: 100,
            ticks: { color: '#a1a1aa' },
            grid: { color: 'rgba(255,255,255,0.06)' },
        },
    },
};
</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold leading-tight text-zinc-100">
                        UbayaChoirHub Dashboard
                    </h2>
                    <p v-if="periodeAktif" class="text-sm text-zinc-400">
                        Periode: {{ periodeAktif.nama_periode }}
                    </p>
                </div>
                <Link
                    v-if="userRole === 'pelatih'"
                    :href="route('evaluasi.index')"
                    class="inline-flex w-fit items-center rounded-lg bg-violet-500/20 px-4 py-2 text-sm font-medium text-violet-300 ring-1 ring-violet-500/40 hover:bg-violet-500/30"
                >
                    + Input Evaluasi
                </Link>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
                <!-- Filter Target: Tim / Sectional -->
                <div class="flex flex-wrap items-center gap-2">
                    <span class="mr-2 text-xs uppercase tracking-wider text-zinc-400">
                        Target Grafik:
                    </span>
                    <button
                        type="button"
                        @click="pilihTarget('tim')"
                        class="rounded-full px-3.5 py-1.5 text-xs font-medium transition"
                        :class="
                            filters?.target === 'tim'
                                ? 'bg-violet-600 text-white'
                                : 'bg-zinc-900 text-zinc-300 ring-1 ring-zinc-700 hover:bg-zinc-800'
                        "
                    >
                        Tim
                    </button>
                    <button
                        v-for="suara in jenisSuaraList"
                        :key="suara.id"
                        type="button"
                        @click="pilihTarget('sectional', suara.id)"
                        class="rounded-full px-3.5 py-1.5 text-xs font-medium transition"
                        :class="
                            filters?.target === 'sectional' &&
                            filters?.jenis_suara_id === suara.id
                                ? 'bg-violet-600 text-white'
                                : 'bg-zinc-900 text-zinc-300 ring-1 ring-zinc-700 hover:bg-zinc-800'
                        "
                    >
                        {{ suara.nama_suara }} ({{ suara.singkatan }})
                    </button>
                </div>

                <!-- Filter Rentang Pertemuan -->
                <div
                    v-if="daftarPertemuan?.length"
                    class="flex flex-wrap items-center gap-3 rounded-xl border border-zinc-800 bg-zinc-900/70 px-4 py-3"
                >
                    <span class="text-xs uppercase tracking-wider text-zinc-400">
                        Rentang Pertemuan:
                    </span>

                    <div class="flex items-center gap-2">
                        <select
                            v-model.number="dari"
                            @change="terapkanFilter()"
                            class="rounded-lg border-zinc-700 bg-zinc-950 py-1 text-xs text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                        >
                            <option v-for="p in daftarPertemuan" :key="'d-' + p" :value="p">
                                P{{ p }}
                            </option>
                        </select>

                        <span class="text-xs text-zinc-500">s/d</span>

                        <select
                            v-model.number="sampai"
                            @change="terapkanFilter()"
                            class="rounded-lg border-zinc-700 bg-zinc-950 py-1 text-xs text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                        >
                            <option v-for="p in daftarPertemuan" :key="'s-' + p" :value="p">
                                P{{ p }}
                            </option>
                        </select>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 sm:ms-auto">
                        <button
                            type="button"
                            @click="pilihPresetTerakhir(10)"
                            class="rounded-md bg-zinc-800 px-2.5 py-1 text-xs text-zinc-300 hover:bg-zinc-700"
                        >
                            10 Terakhir
                        </button>
                        <button
                            type="button"
                            @click="pilihPresetTerakhir(20)"
                            class="rounded-md bg-zinc-800 px-2.5 py-1 text-xs text-zinc-300 hover:bg-zinc-700"
                        >
                            20 Terakhir
                        </button>
                        <button
                            type="button"
                            @click="pilihPresetTerakhir(null)"
                            class="rounded-md bg-violet-500/20 px-2.5 py-1 text-xs text-violet-300 ring-1 ring-violet-500/40 hover:bg-violet-500/30"
                        >
                            Semua
                        </button>
                    </div>
                </div>

                <!-- KPI Cards -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                        <p class="text-xs uppercase tracking-wider text-zinc-400">
                            Total Sesi Latihan
                        </p>
                        <p class="mt-2 text-3xl font-semibold text-zinc-100">
                            {{ stats.totalSesi }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                        <p class="text-xs uppercase tracking-wider text-zinc-400">
                            Rata-rata WMA ({{ labelTargetAktif }})
                        </p>
                        <p class="mt-2 text-3xl font-semibold text-emerald-300">
                            {{ stats.rataWmaTim }}
                        </p>
                    </div>
                    <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-5">
                        <p class="text-xs uppercase tracking-wider text-zinc-400">
                            Peringatan Dini ({{ labelTargetAktif }})
                        </p>
                        <p class="mt-2 text-3xl font-semibold text-amber-300">
                            {{ stats.totalPeringatan }}
                        </p>
                    </div>
                </div>

                <!-- Grafik Tren WMA -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-6">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-semibold text-zinc-200">
                            Tren Nilai WMA {{ labelTargetAktif }} per Kriteria
                        </h3>

                        <button
                            type="button"
                            @click="pilihSemuaKriteria"
                            class="rounded-full bg-violet-500/15 px-3 py-1 text-xs font-medium text-violet-300 ring-1 ring-violet-500/30 hover:bg-violet-500/25"
                        >
                            Semua
                        </button>
                    </div>

                    <div class="h-72">
                        <Line
                            ref="lineChartRef"
                            :data="filteredChartData"
                            :options="chartOptions"
                        />
                    </div>

                    <div class="mt-4 flex flex-wrap gap-x-5 gap-y-2 border-t border-zinc-800 pt-3 text-xs text-zinc-400">
                        <div
                            v-for="k in semuaKriteria"
                            :key="'info-' + k.label"
                            class="inline-flex items-center gap-1.5"
                        >
                            <span
                                class="h-2.5 w-2.5 rounded-sm"
                                :style="{ backgroundColor: k.color }"
                            ></span>
                            <span class="font-semibold text-zinc-200">{{ k.label }}:</span>
                            <span>{{ k.nama }}</span>
                            <span class="text-zinc-500">(min {{ k.standar }})</span>
                        </div>
                    </div>
                </div>

                <!-- Peringatan Dini & Rekomendasi -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-6">
                    <h3 class="mb-4 text-sm font-semibold text-zinc-200">
                        Peringatan Dini & Rekomendasi Terbaru ({{ labelTargetAktif }})
                    </h3>
                    <div v-if="peringatanTerbaru.length === 0" class="text-sm text-zinc-400">
                        Belum ada peringatan dini untuk target {{ labelTargetAktif }} pada rentang ini.
                    </div>
                    <div v-else class="space-y-3">
                        <div
                            v-for="item in peringatanTerbaru"
                            :key="item.id"
                            class="flex flex-col justify-between gap-2 rounded-lg border border-zinc-800 bg-zinc-950/60 p-4 md:flex-row md:items-center"
                        >
                            <div>
                                <p class="text-sm font-medium text-zinc-100">
                                    {{ item.kriteria }}
                                    <span class="ml-2 text-xs text-zinc-400">({{ item.pertemuan }})</span>
                                </p>
                                <p v-if="item.rekomendasi.length" class="mt-1 text-xs text-violet-300">
                                    Rekomendasi: {{ item.rekomendasi.join(', ') }}
                                </p>
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-sm font-semibold text-zinc-200">
                                    WMA {{ item.nilai_wma }}
                                </span>
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                                    :class="
                                        item.status_tren === 'menurun'
                                            ? 'bg-red-500/20 text-red-300'
                                            : 'bg-amber-500/20 text-amber-300'
                                    "
                                >
                                    {{ item.status_tren }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>