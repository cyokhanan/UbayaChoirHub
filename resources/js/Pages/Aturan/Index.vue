<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, router, useForm } from '@inertiajs/vue3';

const props = defineProps({
    aturanList: Array,
    kriteriaList: Array,
});

const form = useForm({
    kode_rule: '',
    kriteria_penilaian_id: props.kriteriaList[0]?.id ?? '',
    operator: '<',
    batas_skor: 75,
    kondisi_tren_wma: 'semua',
    judul_rekomendasi: '',
    detail_latihan: '',
});

const submit = () => {
    form.post(route('aturan.store'), {
        preserveScroll: true,
        onSuccess: () => form.reset('kode_rule', 'judul_rekomendasi', 'detail_latihan'),
    });
};

const toggleAktif = (item) => {
    router.put(
        route('aturan.update', item.id),
        {
            operator: item.operator,
            batas_skor: item.batas_skor,
            kondisi_tren_wma: item.kondisi_tren_wma,
            judul_rekomendasi: item.judul_rekomendasi,
            detail_latihan: item.detail_latihan,
            status_aktif: !item.status_aktif,
        },
        { preserveScroll: true }
    );
};

const hapus = (id) => {
    if (confirm('Hapus aturan ini?')) {
        router.delete(route('aturan.destroy', id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Aturan Forward Chaining" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-zinc-100">
                Basis Aturan Forward Chaining
            </h2>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-6xl space-y-6 sm:px-6 lg:px-8">
                <div
                    v-if="$page.props.flash?.success"
                    class="rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-300"
                >
                    {{ $page.props.flash.success }}
                </div>

                <!-- Form Tambah Aturan -->
                <form
                    @submit.prevent="submit"
                    class="space-y-4 rounded-xl border border-zinc-800 bg-zinc-900 p-6"
                >
                    <h3 class="text-sm font-semibold text-zinc-200">Tambah Aturan Baru</h3>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                        <div>
                            <label class="mb-1 block text-xs text-zinc-400">Kode Rule</label>
                            <input
                                v-model="form.kode_rule"
                                type="text"
                                placeholder="R06"
                                class="w-full rounded-lg border-zinc-700 bg-zinc-950 text-sm text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                            />
                            <p v-if="form.errors.kode_rule" class="mt-1 text-xs text-red-400">
                                {{ form.errors.kode_rule }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs text-zinc-400">Kriteria</label>
                            <select
                                v-model="form.kriteria_penilaian_id"
                                class="w-full rounded-lg border-zinc-700 bg-zinc-950 text-sm text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                            >
                                <option v-for="k in kriteriaList" :key="k.id" :value="k.id">
                                    {{ k.kode_kriteria }} — {{ k.nama_kriteria }}
                                </option>
                            </select>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="mb-1 block text-xs text-zinc-400">Operator</label>
                                <select
                                    v-model="form.operator"
                                    class="w-full rounded-lg border-zinc-700 bg-zinc-950 text-sm text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                                >
                                    <option value="<">&lt;</option>
                                    <option value="<=">&lt;=</option>
                                </select>
                            </div>
                            <div>
                                <label class="mb-1 block text-xs text-zinc-400">Batas Skor</label>
                                <input
                                    v-model.number="form.batas_skor"
                                    type="number"
                                    min="0"
                                    max="100"
                                    step="0.01"
                                    class="w-full rounded-lg border-zinc-700 bg-zinc-950 text-sm text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="mb-1 block text-xs text-zinc-400">Kondisi Tren WMA</label>
                            <select
                                v-model="form.kondisi_tren_wma"
                                class="w-full rounded-lg border-zinc-700 bg-zinc-950 text-sm text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                            >
                                <option value="semua">Semua</option>
                                <option value="menurun">Menurun</option>
                                <option value="stabil">Stabil</option>
                                <option value="naik">Naik</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-zinc-400">Judul Rekomendasi</label>
                        <input
                            v-model="form.judul_rekomendasi"
                            type="text"
                            placeholder="Contoh: Intensive Pitch Correction Drill"
                            class="w-full rounded-lg border-zinc-700 bg-zinc-950 text-sm text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                        />
                    </div>

                    <div>
                        <label class="mb-1 block text-xs text-zinc-400">Detail Latihan</label>
                        <textarea
                            v-model="form.detail_latihan"
                            rows="2"
                            class="w-full rounded-lg border-zinc-700 bg-zinc-950 text-sm text-zinc-100 focus:border-violet-500 focus:ring-violet-500"
                            placeholder="Deskripsi latihan yang disarankan kepada tim atau sectional..."
                        ></textarea>
                    </div>

                    <div class="flex justify-end">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-lg bg-violet-600 px-5 py-2 text-sm font-medium text-white hover:bg-violet-500 disabled:opacity-50"
                        >
                            Tambah Aturan
                        </button>
                    </div>
                </form>

                <!-- Tabel Aturan -->
                <div class="rounded-xl border border-zinc-800 bg-zinc-900 p-6">
                    <h3 class="mb-4 text-sm font-semibold text-zinc-200">Daftar Aturan Aktif</h3>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-zinc-300">
                            <thead class="border-b border-zinc-800 text-xs uppercase text-zinc-400">
                                <tr>
                                    <th class="py-2 pr-4">Kode</th>
                                    <th class="py-2 pr-4">Kondisi IF</th>
                                    <th class="py-2 pr-4">Rekomendasi THEN</th>
                                    <th class="py-2 pr-4">Status</th>
                                    <th class="py-2 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-zinc-800/60">
                                <tr v-for="item in aturanList" :key="item.id">
                                    <td class="py-3 pr-4 font-semibold text-violet-300">
                                        {{ item.kode_rule }}
                                    </td>
                                    <td class="py-3 pr-4">
                                        <span class="text-zinc-100">{{ item.kriteria_penilaian?.kode_kriteria }}</span>
                                        {{ item.operator }} {{ item.batas_skor }}
                                        <span class="ml-1 text-xs text-zinc-400">(tren: {{ item.kondisi_tren_wma }})</span>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <p class="font-medium text-zinc-100">{{ item.judul_rekomendasi }}</p>
                                        <p class="text-xs text-zinc-400">{{ item.detail_latihan }}</p>
                                    </td>
                                    <td class="py-3 pr-4">
                                        <button
                                            @click="toggleAktif(item)"
                                            class="rounded-full px-2.5 py-0.5 text-xs font-medium"
                                            :class="item.status_aktif
                                                ? 'bg-emerald-500/20 text-emerald-300'
                                                : 'bg-zinc-700/60 text-zinc-400'"
                                        >
                                            {{ item.status_aktif ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button
                                            @click="hapus(item.id)"
                                            class="text-xs text-red-400 hover:text-red-300"
                                        >
                                            Hapus
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>