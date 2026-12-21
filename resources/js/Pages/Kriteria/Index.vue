<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({ kriteriaList: Array });

const edit = ref(null);
const form = useForm({ nama_kriteria: '', standar_minimum: 75, deskripsi_rubrik: '' });
const bukaEdit = (k) => {
    edit.value = k;
    form.clearErrors();
    Object.assign(form, {
        nama_kriteria: k.nama_kriteria,
        standar_minimum: Number(k.standar_minimum),
        deskripsi_rubrik: k.deskripsi_rubrik ?? '',
    });
};
const simpan = () => form.put(route('kriteria.update', edit.value.id), {
    preserveScroll: true,
    onSuccess: () => (edit.value = null),
});
</script>

<template>
    <Head title="Kriteria Penilaian" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold text-zinc-100">Kriteria Penilaian</h2>
                <p class="text-sm text-zinc-400">Lima aspek penilaian lomba beserta standar minimum kelayakan.</p>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-5xl space-y-4 px-4 sm:px-6 lg:px-8">
                <div class="rounded-xl border border-zinc-800 bg-zinc-900/60 p-4 text-sm text-zinc-400">
                    <b class="text-zinc-200">Standar minimum</b> dipakai untuk menandai nilai di bawah standar dan memicu peringatan dini.
                    Bobot pada WMA melekat pada urutan sesi (sesi terbaru berbobot terbesar), bukan pada kriteria, sehingga setiap kriteria dihitung setara.
                </div>

                <div v-for="k in kriteriaList" :key="k.id" class="card flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="flex gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-violet-500/15 font-mono text-sm font-semibold text-violet-300">
                            {{ k.kode_kriteria }}
                        </div>
                        <div>
                            <h3 class="text-base font-semibold text-zinc-100">{{ k.nama_kriteria }}</h3>
                            <p class="mt-1 text-sm text-zinc-400">{{ k.deskripsi_rubrik || 'Belum ada deskripsi rubrik.' }}</p>
                            <p class="mt-2 text-xs text-zinc-500">
                                {{ k.detail_nilai_kriteria_count }} nilai tercatat · {{ k.aturan_forward_chaining_count }} aturan terkait
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-4 sm:flex-col sm:items-end">
                        <div class="text-right">
                            <p class="text-xs uppercase tracking-wider text-zinc-500">Standar min.</p>
                            <p class="text-2xl font-semibold text-zinc-100">{{ Number(k.standar_minimum) }}</p>
                        </div>
                        <button class="btn-secondary" @click="bukaEdit(k)">Edit</button>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="!!edit" max-width="lg" @close="edit = null">
            <form v-if="edit" class="p-6" @submit.prevent="simpan">
                <h3 class="text-lg font-semibold text-zinc-100">Edit Kriteria {{ edit.kode_kriteria }}</h3>
                <div class="mt-5 space-y-4">
                    <div>
                        <label class="label">Nama kriteria</label>
                        <input v-model="form.nama_kriteria" type="text" class="field" required />
                        <p v-if="form.errors.nama_kriteria" class="error">{{ form.errors.nama_kriteria }}</p>
                    </div>
                    <div>
                        <label class="label">Standar minimum (0–100)</label>
                        <input v-model.number="form.standar_minimum" type="number" min="0" max="100" step="0.01" class="field" required />
                        <p v-if="form.errors.standar_minimum" class="error">{{ form.errors.standar_minimum }}</p>
                        <p v-if="Number(form.standar_minimum) !== Number(edit.standar_minimum)" class="mt-2 rounded-lg bg-violet-500/10 p-2 text-xs text-violet-200">
                            Status ambang seluruh nilai {{ edit.kode_kriteria }} dan peringatan dini akan disesuaikan dengan standar baru.
                        </p>
                    </div>
                    <div>
                        <label class="label">Deskripsi rubrik</label>
                        <textarea v-model="form.deskripsi_rubrik" rows="3" class="field"></textarea>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="edit = null">Batal</button>
                    <button type="submit" class="btn-primary" :disabled="form.processing">Simpan</button>
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
