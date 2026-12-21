<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { daftarLagu, tanggal, JENIS_LATIHAN } from '@/utils/format';

const props = defineProps({
    jadwalList: Array,
    periodeList: Array,
    periodeId: Number,
    jumlahTarget: Number,
    saranPertemuan: Number,
});

const periodeTerpilih = computed(() => props.periodeList.find((p) => p.id === props.periodeId));
const gantiPeriode = (e) => router.get(route('jadwal.index'), { periode: e.target.value });

const kosong = () => ({
    periode_evaluasi_id: props.periodeId ?? '',
    nama_event: periodeTerpilih.value?.nama_periode ?? '',
    pertemuan_ke: props.saranPertemuan ?? 1,
    tanggal: new Date().toISOString().slice(0, 10),
    jam_mulai: '18:00',
    jam_selesai: '20:30',
    lokasi: 'Ruang Latihan UKM Paduan Suara Ubaya',
    materi_lagu: '',
    jenis_latihan: 'rutin',
});

const form = useForm(kosong());
const modalTerbuka = ref(false);
const editId = ref(null);

const bukaTambah = () => {
    editId.value = null;
    form.defaults(kosong());
    form.reset();
    form.clearErrors();
    modalTerbuka.value = true;
};
const bukaEdit = (j) => {
    editId.value = j.id;
    form.clearErrors();
    Object.assign(form, {
        periode_evaluasi_id: j.periode_evaluasi_id,
        nama_event: j.nama_event,
        pertemuan_ke: j.pertemuan_ke,
        tanggal: j.tanggal,
        jam_mulai: j.jam_mulai,
        jam_selesai: j.jam_selesai,
        lokasi: j.lokasi,
        materi_lagu: j.materi_lagu,
        jenis_latihan: j.jenis_latihan,
    });
    modalTerbuka.value = true;
};
const simpan = () => {
    const opsi = { preserveScroll: true, onSuccess: () => (modalTerbuka.value = false) };
    if (editId.value) form.put(route('jadwal.update', editId.value), opsi);
    else form.post(route('jadwal.store'), opsi);
};

const hapusItem = ref(null);
const hapus = () => router.delete(route('jadwal.destroy', hapusItem.value.id), {
    preserveScroll: true,
    onFinish: () => (hapusItem.value = null),
});

const hariIni = new Date().toISOString().slice(0, 10);
const statusEvaluasi = (j) => {
    const n = j.target_dievaluasi.length;
    if (n === 0) return { teks: 'Belum dievaluasi', kelas: 'bg-zinc-700/60 text-zinc-300 hover:bg-zinc-700' };
    if (n >= props.jumlahTarget) return { teks: `Lengkap ${n}/${props.jumlahTarget}`, kelas: 'bg-emerald-500/15 text-emerald-300 hover:bg-emerald-500/25' };
    return { teks: `Sebagian ${n}/${props.jumlahTarget}`, kelas: 'bg-amber-500/15 text-amber-300 hover:bg-amber-500/25' };
};
</script>

<template>
    <Head title="Jadwal Latihan" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-100">Jadwal Latihan</h2>
                    <p class="text-sm text-zinc-400">Urutan pertemuan menjadi deret waktu perhitungan WMA.</p>
                </div>
                <div class="flex items-center gap-2">
                    <select :value="periodeId" @change="gantiPeriode" class="field w-auto">
                        <option v-for="p in periodeList" :key="p.id" :value="p.id">
                            {{ p.nama_periode }}{{ p.status_periode === 'berjalan' ? ' (berjalan)' : '' }}
                        </option>
                    </select>
                    <button v-if="periodeId" type="button" class="btn-primary whitespace-nowrap" @click="bukaTambah">+ Tambah Jadwal</button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="!periodeId" class="card text-center text-sm text-zinc-400">
                    Belum ada periode. <Link :href="route('periode.index')" class="text-violet-300 underline">Buat periode evaluasi</Link> terlebih dahulu.
                </div>

                <div v-else class="card overflow-hidden p-0">
                    <div class="flex items-center justify-between px-6 pt-5">
                        <h3 class="card-title">{{ jadwalList.length }} pertemuan</h3>
                        <p class="text-xs text-zinc-500">Klik status evaluasi untuk langsung menilai sesi tersebut.</p>
                    </div>
                    <div class="mt-3 overflow-x-auto">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th class="pl-6">Sesi</th>
                                    <th>Tanggal &amp; Jam</th>
                                    <th>Materi</th>
                                    <th>Jenis</th>
                                    <th>Status Evaluasi</th>
                                    <th class="pr-6 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!jadwalList.length">
                                    <td colspan="6" class="py-10 text-center text-zinc-500">Belum ada jadwal pada periode ini.</td>
                                </tr>
                                <tr v-for="j in jadwalList" :key="j.id" class="hover:bg-zinc-800/30" :class="j.tanggal === hariIni ? 'bg-violet-500/5' : ''">
                                    <td class="pl-6">
                                        <p class="font-semibold text-zinc-100">P{{ j.pertemuan_ke }}</p>
                                        <p class="text-xs text-zinc-500">{{ j.nama_event }}</p>
                                    </td>
                                    <td>
                                        <p class="text-zinc-200">{{ tanggal(j.tanggal, true) }}</p>
                                        <p class="text-xs text-zinc-500">{{ j.jam_mulai }}–{{ j.jam_selesai }} · {{ j.lokasi }}</p>
                                    </td>
                                    <td>
                                        <ul class="space-y-0.5">
                                            <li v-for="lagu in daftarLagu(j.materi_lagu)" :key="lagu" class="text-zinc-200">♪ {{ lagu }}</li>
                                        </ul>
                                    </td>
                                    <td><span class="badge bg-zinc-800 text-zinc-300">{{ JENIS_LATIHAN[j.jenis_latihan] }}</span></td>
                                    <td>
                                        <Link
                                            :href="route('evaluasi.index', { jadwal: j.id })"
                                            class="badge transition"
                                            :class="statusEvaluasi(j).kelas"
                                            :title="j.target_dievaluasi.length ? 'Sudah dinilai: ' + j.target_dievaluasi.join(', ') : 'Nilai sesi ini'"
                                        >
                                            {{ statusEvaluasi(j).teks }} →
                                        </Link>
                                        <p v-if="j.target_dievaluasi.length" class="mt-1 text-[11px] text-zinc-500">{{ j.target_dievaluasi.join(' · ') }}</p>
                                    </td>
                                    <td class="whitespace-nowrap pr-6 text-right">
                                        <button class="btn-ghost" @click="bukaEdit(j)">Edit</button>
                                        <button class="btn-ghost text-red-400 hover:text-red-300" @click="hapusItem = j">Hapus</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="modalTerbuka" max-width="2xl" @close="modalTerbuka = false">
            <form class="p-6" @submit.prevent="simpan">
                <h3 class="text-lg font-semibold text-zinc-100">{{ editId ? 'Edit Jadwal' : 'Tambah Jadwal Latihan' }}</h3>
                <p v-if="editId" class="mt-1 text-sm text-zinc-400">Mengubah nomor pertemuan atau periode akan menghitung ulang WMA sesi terkait.</p>
                <div class="mt-5 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label">Periode</label>
                        <select v-model="form.periode_evaluasi_id" class="field">
                            <option v-for="p in periodeList" :key="p.id" :value="p.id">{{ p.nama_periode }}</option>
                        </select>
                        <p v-if="form.errors.periode_evaluasi_id" class="error">{{ form.errors.periode_evaluasi_id }}</p>
                    </div>
                    <div>
                        <label class="label">Nama event</label>
                        <input v-model="form.nama_event" type="text" class="field" required />
                        <p v-if="form.errors.nama_event" class="error">{{ form.errors.nama_event }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Pertemuan ke-</label>
                            <input v-model.number="form.pertemuan_ke" type="number" min="1" class="field" required />
                            <p v-if="form.errors.pertemuan_ke" class="error">{{ form.errors.pertemuan_ke }}</p>
                        </div>
                        <div>
                            <label class="label">Jenis latihan</label>
                            <select v-model="form.jenis_latihan" class="field">
                                <option v-for="(label, key) in JENIS_LATIHAN" :key="key" :value="key">{{ label }}</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="label">Tanggal</label>
                        <input v-model="form.tanggal" type="date" class="field" required />
                        <p v-if="form.errors.tanggal" class="error">{{ form.errors.tanggal }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">Jam mulai</label>
                            <input v-model="form.jam_mulai" type="time" class="field" required />
                            <p v-if="form.errors.jam_mulai" class="error">{{ form.errors.jam_mulai }}</p>
                        </div>
                        <div>
                            <label class="label">Jam selesai</label>
                            <input v-model="form.jam_selesai" type="time" class="field" required />
                            <p v-if="form.errors.jam_selesai" class="error">{{ form.errors.jam_selesai }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="label">Lokasi</label>
                        <input v-model="form.lokasi" type="text" class="field" required />
                        <p v-if="form.errors.lokasi" class="error">{{ form.errors.lokasi }}</p>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Materi lagu <span class="text-zinc-600">(pisahkan dengan ; bila lebih dari satu)</span></label>
                        <input v-model="form.materi_lagu" type="text" class="field" placeholder="Contoh: O Magnum Mysterium - Javier Busto; Piso Surit - Bagus Syafrieza Paradhika" required />
                        <p v-if="form.errors.materi_lagu" class="error">{{ form.errors.materi_lagu }}</p>
                    </div>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="modalTerbuka = false">Batal</button>
                    <button type="submit" class="btn-primary" :disabled="form.processing">{{ editId ? 'Simpan Perubahan' : 'Tambah Jadwal' }}</button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog
            :show="!!hapusItem"
            title="Hapus jadwal?"
            confirm-label="Ya, hapus"
            @close="hapusItem = null"
            @confirm="hapus"
        >
            <template v-if="hapusItem">
                Jadwal <b class="text-zinc-200">P{{ hapusItem.pertemuan_ke }} ({{ tanggal(hapusItem.tanggal) }})</b> akan dihapus.
                <template v-if="hapusItem.target_dievaluasi.length">
                    Sesi ini sudah memiliki {{ hapusItem.target_dievaluasi.length }} evaluasi yang ikut terhapus, dan WMA sesi sesudahnya akan dihitung ulang.
                </template>
            </template>
        </ConfirmDialog>
    </AuthenticatedLayout>
</template>
