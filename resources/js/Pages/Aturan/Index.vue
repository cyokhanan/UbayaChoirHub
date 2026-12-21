<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    aturanList: Array,
    kriteriaList: Array,
    filters: Object,
    saranKode: String,
});

const TREN = { semua: 'Semua tren', menurun: 'Menurun', stabil: 'Stabil', naik: 'Naik' };

// ---------- Form tambah / edit (satu modal)
const kosong = () => ({
    kode_rule: props.saranKode,
    kriteria_penilaian_id: props.kriteriaList[0]?.id ?? '',
    operator: '<',
    batas_skor: 75,
    kondisi_tren_wma: 'semua',
    judul_rekomendasi: '',
    detail_latihan: '',
    status_aktif: true,
});
const form = useForm(kosong());
const modal = ref(false);
const editId = ref(null);

const bukaTambah = () => {
    editId.value = null;
    form.defaults(kosong());
    form.reset();
    form.clearErrors();
    modal.value = true;
};
const bukaEdit = (a) => {
    editId.value = a.id;
    form.clearErrors();
    Object.assign(form, {
        kode_rule: a.kode_rule,
        kriteria_penilaian_id: a.kriteria_penilaian_id,
        operator: a.operator,
        batas_skor: Number(a.batas_skor),
        kondisi_tren_wma: a.kondisi_tren_wma,
        judul_rekomendasi: a.judul_rekomendasi,
        detail_latihan: a.detail_latihan,
        status_aktif: !!a.status_aktif,
    });
    modal.value = true;
};
const simpan = () => {
    const opsi = { preserveScroll: true, onSuccess: () => (modal.value = false) };
    if (editId.value) form.put(route('aturan.update', editId.value), opsi);
    else form.post(route('aturan.store'), opsi);
};

const toggleAktif = (a) => router.put(route('aturan.update', a.id), {
    kode_rule: a.kode_rule,
    kriteria_penilaian_id: a.kriteria_penilaian_id,
    operator: a.operator,
    batas_skor: a.batas_skor,
    kondisi_tren_wma: a.kondisi_tren_wma,
    judul_rekomendasi: a.judul_rekomendasi,
    detail_latihan: a.detail_latihan,
    status_aktif: !a.status_aktif,
}, { preserveScroll: true });

// ---------- Filter & pencarian
const fKriteria = ref(props.filters?.kriteria ?? '');
const fStatus = ref(props.filters?.status ?? '');
const fCari = ref(props.filters?.cari ?? '');
const terapkan = () => {
    const params = {};
    if (fKriteria.value) params.kriteria = fKriteria.value;
    if (fStatus.value) params.status = fStatus.value;
    if (fCari.value) params.cari = fCari.value;
    router.get(route('aturan.index'), params, { preserveState: true, preserveScroll: true, replace: true });
};
let t = null;
watch(fCari, () => {
    clearTimeout(t);
    t = setTimeout(terapkan, 350);
});
const pilihKriteria = (k) => {
    fKriteria.value = k;
    terapkan();
};

// ---------- Hapus & terapkan ulang
const hapusItem = ref(null);
const hapus = () => router.delete(route('aturan.destroy', hapusItem.value.id), {
    preserveScroll: true,
    onFinish: () => (hapusItem.value = null),
});
const konfirmasiTerapkan = ref(false);
const menerapkan = ref(false);
const terapkanUlang = () => {
    menerapkan.value = true;
    router.post(route('aturan.terapkan-ulang'), {}, {
        preserveScroll: true,
        onFinish: () => {
            menerapkan.value = false;
            konfirmasiTerapkan.value = false;
        },
    });
};
</script>

<template>
    <Head title="Aturan Forward Chaining" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-100">Basis Aturan Forward Chaining</h2>
                    <p class="text-sm text-zinc-400">IF nilai WMA kriteria &lt; batas AND tren sesuai THEN rekomendasi latihan.</p>
                </div>
                <div class="flex gap-2">
                    <button type="button" class="btn-secondary whitespace-nowrap" @click="konfirmasiTerapkan = true">Terapkan ke Riwayat</button>
                    <button type="button" class="btn-primary whitespace-nowrap" @click="bukaTambah">+ Tambah Aturan</button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- Filter -->
                <div class="flex flex-col gap-3 rounded-xl border border-zinc-800 bg-zinc-900/60 p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="mr-1 text-xs uppercase tracking-wider text-zinc-500">Kriteria</span>
                        <button type="button" @click="pilihKriteria('')" :class="!fKriteria ? 'chip-on' : 'chip-off'">Semua</button>
                        <button v-for="k in kriteriaList" :key="k.id" type="button" @click="pilihKriteria(k.kode_kriteria)" :class="fKriteria === k.kode_kriteria ? 'chip-on' : 'chip-off'" :title="k.nama_kriteria">
                            {{ k.kode_kriteria }}
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <select v-model="fStatus" @change="terapkan" class="field w-auto py-1.5 text-xs">
                            <option value="">Semua status</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                        <input v-model="fCari" type="search" placeholder="Cari kode / judul…" class="field w-56 py-1.5 text-xs" />
                    </div>
                </div>

                <div class="card overflow-hidden p-0">
                    <div class="flex items-center justify-between px-6 pt-5">
                        <h3 class="card-title">{{ aturanList.length }} aturan</h3>
                        <p class="text-xs text-zinc-500">Klik status untuk mengaktifkan/menonaktifkan aturan.</p>
                    </div>
                    <div class="mt-3 overflow-x-auto">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th class="pl-6">Kode</th>
                                    <th>Kondisi IF</th>
                                    <th>Rekomendasi THEN</th>
                                    <th class="text-center">Terpicu</th>
                                    <th>Status</th>
                                    <th class="pr-6 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!aturanList.length">
                                    <td colspan="6" class="py-10 text-center text-zinc-500">Tidak ada aturan yang cocok.</td>
                                </tr>
                                <tr v-for="a in aturanList" :key="a.id" class="hover:bg-zinc-800/30">
                                    <td class="pl-6 font-mono font-semibold text-violet-300">{{ a.kode_rule }}</td>
                                    <td class="whitespace-nowrap">
                                        <code class="text-xs text-sky-300">
                                            IF {{ a.kriteria_penilaian?.kode_kriteria }} {{ a.operator }} {{ Number(a.batas_skor) }}
                                        </code>
                                        <p class="text-xs text-zinc-500">tren: {{ TREN[a.kondisi_tren_wma] }}</p>
                                        <p class="text-[11px] text-zinc-600">{{ a.kriteria_penilaian?.nama_kriteria }}</p>
                                    </td>
                                    <td class="max-w-md">
                                        <p class="font-medium text-zinc-100">{{ a.judul_rekomendasi }}</p>
                                        <p class="text-xs text-zinc-400">{{ a.detail_latihan }}</p>
                                    </td>
                                    <td class="text-center tabular-nums text-zinc-300">{{ a.detail_rekomendasi_count }}×</td>
                                    <td>
                                        <button @click="toggleAktif(a)" class="badge" :class="a.status_aktif ? 'bg-emerald-500/20 text-emerald-300' : 'bg-zinc-700/60 text-zinc-400'">
                                            {{ a.status_aktif ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </td>
                                    <td class="whitespace-nowrap pr-6 text-right">
                                        <button class="btn-ghost" @click="bukaEdit(a)">Edit</button>
                                        <button
                                            class="btn-ghost text-red-400 hover:text-red-300"
                                            :disabled="a.detail_rekomendasi_count > 0"
                                            :title="a.detail_rekomendasi_count > 0 ? 'Sudah tercatat di jejak inferensi — nonaktifkan saja' : 'Hapus aturan'"
                                            @click="hapusItem = a"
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

        <Modal :show="modal" max-width="2xl" @close="modal = false">
            <form class="p-6" @submit.prevent="simpan">
                <h3 class="text-lg font-semibold text-zinc-100">{{ editId ? `Edit Aturan ${form.kode_rule}` : 'Tambah Aturan Baru' }}</h3>
                <div class="mt-4 rounded-lg border border-zinc-800 bg-zinc-950/60 p-3 font-mono text-xs text-sky-300">
                    IF WMA {{ kriteriaList.find((k) => k.id === form.kriteria_penilaian_id)?.kode_kriteria }} {{ form.operator }} {{ form.batas_skor }}
                    AND tren {{ form.kondisi_tren_wma === 'semua' ? 'apa pun' : '= ' + form.kondisi_tren_wma }}
                    <span class="text-zinc-300">THEN {{ form.judul_rekomendasi || '…' }}</span>
                </div>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Kode rule</label>
                        <input v-model="form.kode_rule" type="text" class="field font-mono" required />
                        <p v-if="form.errors.kode_rule" class="error">{{ form.errors.kode_rule }}</p>
                    </div>
                    <div>
                        <label class="label">Kriteria</label>
                        <select v-model="form.kriteria_penilaian_id" class="field">
                            <option v-for="k in kriteriaList" :key="k.id" :value="k.id">{{ k.kode_kriteria }} — {{ k.nama_kriteria }}</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Operator</label>
                            <select v-model="form.operator" class="field">
                                <option value="<">&lt;</option>
                                <option value="<=">&lt;=</option>
                            </select>
                        </div>
                        <div>
                            <label class="label">Batas skor</label>
                            <input v-model.number="form.batas_skor" type="number" min="0" max="100" step="0.01" class="field" required />
                            <p v-if="form.errors.batas_skor" class="error">{{ form.errors.batas_skor }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="label">Kondisi tren WMA</label>
                        <select v-model="form.kondisi_tren_wma" class="field">
                            <option v-for="(label, key) in TREN" :key="key" :value="key">{{ label }}</option>
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Judul rekomendasi</label>
                        <input v-model="form.judul_rekomendasi" type="text" class="field" placeholder="Contoh: Pitch Accuracy Exercise" required />
                        <p v-if="form.errors.judul_rekomendasi" class="error">{{ form.errors.judul_rekomendasi }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Detail latihan</label>
                        <textarea v-model="form.detail_latihan" rows="3" class="field" required></textarea>
                        <p v-if="form.errors.detail_latihan" class="error">{{ form.errors.detail_latihan }}</p>
                    </div>
                    <label v-if="editId" class="flex items-center gap-2 text-sm text-zinc-300">
                        <input v-model="form.status_aktif" type="checkbox" class="rounded border-zinc-600 bg-zinc-950 text-violet-600 focus:ring-violet-500" />
                        Aturan aktif
                    </label>
                </div>
                <p class="mt-4 text-xs text-zinc-500">Perubahan berlaku untuk perhitungan berikutnya. Jejak inferensi lama tetap menyimpan isi aturan saat terpicu.</p>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="modal = false">Batal</button>
                    <button type="submit" class="btn-primary" :disabled="form.processing">{{ editId ? 'Simpan Perubahan' : 'Tambah Aturan' }}</button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog :show="!!hapusItem" title="Hapus aturan?" confirm-label="Ya, hapus" @close="hapusItem = null" @confirm="hapus">
            <template v-if="hapusItem">Aturan <b class="text-zinc-200">{{ hapusItem.kode_rule }}</b> akan dihapus permanen.</template>
        </ConfirmDialog>

        <ConfirmDialog
            :show="konfirmasiTerapkan"
            title="Terapkan basis aturan ke seluruh riwayat?"
            confirm-label="Ya, terapkan"
            :danger="false"
            :processing="menerapkan"
            @close="konfirmasiTerapkan = false"
            @confirm="terapkanUlang"
        >
            Inferensi Forward Chaining akan dijalankan ulang pada semua hasil WMA yang tersimpan menggunakan aturan aktif saat ini. Jejak rekomendasi lama akan diganti.
        </ConfirmDialog>
    </AuthenticatedLayout>
</template>
