<script setup>
import {
    Chart as ChartJS, CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend, Filler,
} from 'chart.js';
import { Line } from 'vue-chartjs';
import { computed, ref, watch } from 'vue';

ChartJS.register(CategoryScale, LinearScale, PointElement, LineElement, Tooltip, Legend, Filler);

const props = defineProps({
    chartData: { type: Object, required: true },
    height: { type: String, default: 'h-72' },
    print: { type: Boolean, default: false }, // warna untuk cetak (latar putih)
});

const semua = computed(() => (props.chartData?.datasets ?? []).map((ds) => ({
    label: ds.label, nama: ds.nama ?? ds.label, standar: ds.standar, color: ds.borderColor,
})));
const dipilih = ref(semua.value.map((k) => k.label));
watch(semua, (list) => {
    if (!dipilih.value.length) dipilih.value = list.map((k) => k.label);
});

const toggle = (kode) => {
    if (dipilih.value.includes(kode)) {
        if (dipilih.value.length > 1) dipilih.value = dipilih.value.filter((k) => k !== kode);
    } else {
        dipilih.value = [...dipilih.value, kode];
    }
};

// Garis putus-putus standar minimum hanya ditampilkan saat satu kriteria dipilih
const data = computed(() => {
    const ds = (props.chartData?.datasets ?? []).filter((d) => dipilih.value.includes(d.label));
    const labels = props.chartData?.labels ?? [];
    if (ds.length === 1 && ds[0].standar) {
        ds.push({
            label: `Standar ${ds[0].label}`,
            data: labels.map(() => ds[0].standar),
            borderColor: 'rgba(248,113,113,0.7)',
            borderDash: [6, 4],
            borderWidth: 1.5,
            pointRadius: 0,
            fill: false,
        });
    }
    return { labels, datasets: ds };
});

const teks = computed(() => (props.print ? '#3f3f46' : '#a1a1aa'));
const grid = computed(() => (props.print ? 'rgba(0,0,0,0.08)' : 'rgba(255,255,255,0.06)'));

const options = computed(() => ({
    responsive: true,
    maintainAspectRatio: false,
    animation: props.print ? false : undefined,
    interaction: { mode: 'index', intersect: false },
    elements: { point: { radius: 1.5, hoverRadius: 5 }, line: { borderWidth: 2 } },
    plugins: {
        legend: { labels: { color: props.print ? '#18181b' : '#d4d4d8', boxWidth: 12 } },
        tooltip: {
            callbacks: {
                label(ctx) {
                    const ds = ctx.dataset;
                    return `${ds.label}${ds.nama ? ` (${ds.nama})` : ''}: ${ctx.parsed.y}`;
                },
            },
        },
    },
    scales: {
        x: { ticks: { color: teks.value, maxTicksLimit: 14 }, grid: { color: grid.value } },
        y: { suggestedMin: 50, suggestedMax: 100, ticks: { color: teks.value }, grid: { color: grid.value } },
    },
}));
</script>

<template>
    <div>
        <div v-if="!print" class="mb-3 flex flex-wrap gap-1.5">
            <button
                v-for="k in semua"
                :key="k.label"
                type="button"
                @click="toggle(k.label)"
                class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 transition"
                :class="dipilih.includes(k.label) ? 'bg-zinc-800 text-zinc-100 ring-zinc-600' : 'text-zinc-500 ring-zinc-800 hover:text-zinc-300'"
                :title="k.nama"
            >
                <span class="h-2 w-2 rounded-full" :style="{ backgroundColor: dipilih.includes(k.label) ? k.color : '#52525b' }"></span>
                {{ k.label }}
            </button>
            <button
                type="button"
                class="rounded-full px-2.5 py-1 text-xs font-medium text-violet-300 hover:bg-violet-500/10"
                @click="dipilih = semua.map((k) => k.label)"
            >
                Semua
            </button>
        </div>
        <div :class="height">
            <Line :data="data" :options="options" />
        </div>
        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1.5 text-xs" :class="print ? 'text-zinc-600' : 'text-zinc-500'">
            <span v-for="k in semua" :key="'i-' + k.label" class="inline-flex items-center gap-1.5">
                <span class="h-2 w-2 rounded-sm" :style="{ backgroundColor: k.color }"></span>
                <span class="font-semibold" :class="print ? 'text-zinc-800' : 'text-zinc-300'">{{ k.label }}</span>
                {{ k.nama }} <span>(min {{ k.standar }})</span>
            </span>
        </div>
    </div>
</template>
