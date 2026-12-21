<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { tanggal } from '@/utils/format';

const props = defineProps({ periodeList: Array });

const STATUS = {
    berjalan: { label: 'Berjalan', kelas: 'bg-emerald-500/15 text-emerald-300' },
    direncanakan: { label: 'Direncanakan', kelas: 'bg-sky-500/15 text-sky-300' },
    selesai: { label: 'Selesai (arsip)', kelas: 'bg-zinc-700/60 text-zinc-400' },
};
const berjalan = computed(() => props.periodeList.find((p) => p.status_periode === 'berjalan'));

const kosong = () => ({
    nama_periode: '',
    tanggal_mulai: new Date().toISOString().slice(0, 10),
    tanggal_selesai: '',
    jumlah_sesi_wma: 3,
    status_periode: 'direncanakan',
});
const form = useForm(kosong());
const modal = ref(false);
const editItem = ref(null);

const bukaTambah = () => {
    editItem.value = null;
    form.defaults(kosong());
    form.reset();
    form.clearErrors();
    modal.value = true;
};
const bukaEdit = (p) => {
    editItem.value = p;
    form.clearErrors();
    Object.assign(form, {
        nama_periode: p.nama_periode,
        tanggal_mulai: p.tanggal_mulai_str,
        tanggal_selesai: p.tanggal_selesai_str,
        jumlah_sesi_wma: p.jumlah_sesi_wma,
        status_periode: p.status_periode,
    });
    modal.value = true;
};
const simpan = () => {
    const opsi = { preserveScroll: true, onSuccess: () => (modal.value = false) };
    if (editItem.value) form.put(route('periode.update', editItem.value.id), opsi);
    else form.post(route('periode.store'), opsi);
};

const aktifkanItem = ref(null);
const aktifkan = () => router.patch(route('periode.aktifkan', aktifkanItem.value.id), {}, {
    preserveScroll: true, onFinish: () => (aktifkanItem.value = null),
});
const arsipkan = (p) => router.patch(route('periode.arsipkan', p.id), {}, { preserveScroll: true });
const hapusItem = ref(null);
const hapus = () => router.delete(route('periode.destroy', hapusItem.value.id), {
    preserveScroll: true, onFinish: () => (hapusItem.value = null),
});
</script>

<template>
    <Head title="Periode Evaluasi" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-100">Periode Evaluasi</h2>
                    <p class="text-sm text-zinc-400">Satu periode = satu persiapan kompetisi. Hanya satu periode yang berjalan pada satu waktu.</p>
                </div>
                <button type="button" class="btn-primary" @click="bukaTambah">+ Periode Baru</button>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-4 px-4 sm:px-6 lg:px-8">
                <div v-if="!periodeList.length" class="card text-center text-sm text-zinc-400">Belum ada periode. Buat periode lomba pertama Anda.</div>

                <div
                    v-for="p in periodeList" :key="p.id"
                    class="card flex flex-col gap-4 md:flex-row md:items-center md:justify-between"
                    :class="p.status_periode === 'berjalan' ? 'border-emerald-500/40' : ''"
                >
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="text-base font-semibold text-zinc-100">{{ p.nama_periode }}</h3>
                            <span class="badge" :class="STATUS[p.status_periode]?.kelas">{{ STATUS[p.status_periode]?.label ?? p.status_periode }}</span>
                        </div>
                        <p class="mt-1 text-sm text-zinc-400">{{ tanggal(p.tanggal_mulai_str) }} – {{ tanggal(p.tanggal_selesai_str) }}</p>
                        <div class="mt-3 flex flex-wrap gap-4 text-xs text-zinc-500">
                            <span><b class="text-zinc-200">{{ p.jadwal_latihan_count }}</b> jadwal</span>
                            <span><b class="text-zinc-200">{{ p.jumlah_evaluasi }}</b> evaluasi</span>
                            <span>WMA <b class="text-zinc-200">{{ p.jumlah_sesi_wma }}</b> sesi terakhir</span>
                        </div>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        <Link :href="route('jadwal.index', { periode: p.id })" class="btn-ghost">Jadwal</Link>
                        <Link :href="route('laporan.index', { periode: p.id })" class="btn-ghost">Laporan</Link>
                        <button v-if="p.status_periode !== 'berjalan'" class="btn-ghost text-emerald-300" @click="aktifkanItem = p">Aktifkan</button>
                        <button v-if="p.status_periode !== 'selesai'" class="btn-ghost" @click="arsipkan(p)">Arsipkan</button>
                        <button class="btn-ghost" @click="bukaEdit(p)">Edit</button>
                        <button v-if="!p.jadwal_latihan_count" class="btn-ghost text-red-400 hover:text-red-300" @click="hapusItem = p">Hapus</button>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="modal" max-width="lg" @close="modal = false">
            <form class="p-6" @submit.prevent="simpan">
                <h3 class="text-lg font-semibold text-zinc-100">{{ editItem ? 'Edit Periode' : 'Periode Lomba Baru' }}</h3>
                <div class="mt-5 space-y-4">
                    <div>
                        <label class="label">Nama periode</label>
                        <input v-model="form.nama_periode" type="text" class="field" placeholder="Contoh: Persiapan PESPARAWI Nasional 2026" required />
                        <p v-if="form.errors.nama_periode" class="error">{{ form.errors.nama_periode }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Tanggal mulai</label>
                            <input v-model="form.tanggal_mulai" type="date" class="field" required />
                            <p v-if="form.errors.tanggal_mulai" class="error">{{ form.errors.tanggal_mulai }}</p>
                        </div>
                        <div>
                            <label class="label">Tanggal selesai / lomba</label>
                            <input v-model="form.tanggal_selesai" type="date" class="field" required />
                            <p v-if="form.errors.tanggal_selesai" class="error">{{ form.errors.tanggal_selesai }}</p>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Jumlah sesi WMA (n)</label>
                            <input v-model.number="form.jumlah_sesi_wma" type="number" min="2" max="10" class="field" required />
                            <p class="mt-1 text-[11px] text-zinc-500">Banyak sesi terakhir yang dihitung.</p>
                            <p v-if="form.errors.jumlah_sesi_wma" class="error">{{ form.errors.jumlah_sesi_wma }}</p>
                        </div>
                        <div>
                            <label class="label">Status</label>
                            <select v-model="form.status_periode" class="field">
                                <option value="direncanakan">Direncanakan</option>
                                <option value="berjalan">Berjalan</option>
                                <option value="selesai">Selesai (arsip)</option>
                            </select>
                        </div>
                    </div>
                    <p v-if="form.status_periode === 'berjalan' && berjalan && berjalan.id !== editItem?.id" class="rounded-lg bg-amber-500/10 p-3 text-xs text-amber-200">
                        Periode "{{ berjalan.nama_periode }}" yang sedang berjalan akan otomatis diarsipkan.
                    </p>
                    <p v-if="editItem && form.jumlah_sesi_wma !== editItem.jumlah_sesi_wma" class="rounded-lg bg-violet-500/10 p-3 text-xs text-violet-200">
                        Mengubah n akan menghitung ulang seluruh WMA dan rekomendasi pada periode ini.
                    </p>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="modal = false">Batal</button>
                    <button type="submit" class="btn-primary" :disabled="form.processing">Simpan</button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog :show="!!aktifkanItem" title="Aktifkan periode?" confirm-label="Ya, aktifkan" :danger="false" @close="aktifkanItem = null" @confirm="aktifkan">
            <template v-if="aktifkanItem">
                <b class="text-zinc-200">{{ aktifkanItem.nama_periode }}</b> akan menjadi periode berjalan dan ditampilkan di dashboard.
                <template v-if="berjalan"> Periode "{{ berjalan.nama_periode }}" akan diarsipkan (status selesai).</template>
            </template>
        </ConfirmDialog>
        <ConfirmDialog :show="!!hapusItem" title="Hapus periode?" confirm-label="Ya, hapus" @close="hapusItem = null" @confirm="hapus">
            <template v-if="hapusItem">Periode <b class="text-zinc-200">{{ hapusItem.nama_periode }}</b> belum memiliki jadwal dan akan dihapus permanen.</template>
        </ConfirmDialog>
    </AuthenticatedLayout>
</template>
