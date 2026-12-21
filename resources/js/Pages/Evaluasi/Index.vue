<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref, watch } from 'vue';
import { angka, daftarLagu, ikonTren, kelasTren, tanggal } from '@/utils/format';

const props = defineProps({
    periodeList: Array,
    periodeId: Number,
    jadwalList: Array,
    daftarPertemuan: Array,
    evaluasiList: Object,
    jenisSuaraList: Array,
    kriteriaList: Array,
    filters: Object,
});

const kriteriaById = computed(() => Object.fromEntries(props.kriteriaList.map((k) => [k.id, k])));
const nilaiAwal = () => Object.fromEntries(props.kriteriaList.map((k) => [k.id, '']));

// ---------------- Form input evaluasi baru
const formTerbuka = ref(!!props.filters?.jadwal);
const form = useForm({
    jadwal_latihan_id: props.filters?.jadwal ?? props.jadwalList[props.jadwalList.length - 1]?.id ?? '',
    tipe_evaluasi: 'tim',
    jenis_suara_id: props.jenisSuaraList[0]?.id ?? '',
    catatan_pelatih: '',
    nilai: nilaiAwal(),
});
watch(() => props.filters?.jadwal, (v) => {
    if (v) {
        form.jadwal_latihan_id = v;
        formTerbuka.value = true;
    }
});
const simpan = () => {
    form.transform((d) => ({ ...d, jenis_suara_id: d.tipe_evaluasi === 'sectional' ? d.jenis_suara_id : null }))
        .post(route('evaluasi.store'), {
            preserveScroll: true,
            onSuccess: () => form.reset('catatan_pelatih', 'nilai'),
        });
};
const rataForm = computed(() => {
    const v = Object.values(form.nilai).filter((x) => x !== '' && x !== null).map(Number);
    return v.length ? v.reduce((a, b) => a + b, 0) / v.length : null;
});

// ---------------- Filter
const target = ref(props.filters?.target ?? 'semua');
const dari = ref(props.filters?.dari ?? '');
const sampai = ref(props.filters?.sampai ?? '');
const terapkan = (extra = {}) => {
    const params = { periode: props.periodeId, target: extra.target ?? target.value };
    const d = extra.dari ?? dari.value;
    const s = extra.sampai ?? sampai.value;
    if (d) params.dari = d;
    if (s) params.sampai = s;
    router.get(route('evaluasi.index'), params, { preserveState: true, preserveScroll: true });
};
const pilihTarget = (t) => {
    target.value = t;
    terapkan({ target: t });
};
const reset = () => {
    target.value = 'semua';
    dari.value = '';
    sampai.value = '';
    router.get(route('evaluasi.index'), { periode: props.periodeId });
};
const gantiPeriode = (e) => router.get(route('evaluasi.index'), { periode: e.target.value });

const labelTarget = (e) => (e.tipe_evaluasi === 'tim' ? 'Tim' : e.jenis_suara?.nama_suara ?? 'Sectional');
const nilaiKriteria = (e, kId) => e.detail_nilai_kriteria.find((d) => d.kriteria_penilaian_id === kId);

// ---------------- Detail
const detail = ref(null);
const detailMemuat = ref(false);
const bukaDetail = async (e) => {
    detail.value = { id: e.id };
    detailMemuat.value = true;
    try {
        const { data } = await axios.get(route('evaluasi.show', e.id));
        detail.value = data;
    } finally {
        detailMemuat.value = false;
    }
};

// ---------------- Edit
const edit = ref(null);
const formEdit = useForm({ catatan_pelatih: '', nilai: {} });
const bukaEdit = (e) => {
    edit.value = e;
    formEdit.clearErrors();
    formEdit.catatan_pelatih = e.catatan_pelatih ?? '';
    formEdit.nilai = Object.fromEntries(props.kriteriaList.map((k) => [k.id, Number(nilaiKriteria(e, k.id)?.nilai ?? '')]));
};
const simpanEdit = () => {
    formEdit.put(route('evaluasi.update', edit.value.id), {
        preserveScroll: true,
        onSuccess: () => (edit.value = null),
    });
};

// ---------------- Hapus
const hapusItem = ref(null);
const menghapus = ref(false);
const hapus = () => {
    menghapus.value = true;
    router.delete(route('evaluasi.destroy', hapusItem.value.id), {
        preserveScroll: true,
        onFinish: () => {
            menghapus.value = false;
            hapusItem.value = null;
        },
    });
};
</script>

<template>
    <Head title="Penilaian Evaluasi" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-zinc-100">Penilaian Evaluasi</h2>
                    <p class="text-sm text-zinc-400">Input skor 5 aspek lomba per sesi. WMA dan rekomendasi dihitung otomatis.</p>
                </div>
                <div class="flex items-center gap-2">
                    <select :value="periodeId" @change="gantiPeriode" class="field w-auto">
                        <option v-for="p in periodeList" :key="p.id" :value="p.id">
                            {{ p.nama_periode }}{{ p.status_periode === 'berjalan' ? ' (berjalan)' : '' }}
                        </option>
                    </select>
                    <button type="button" class="btn-primary whitespace-nowrap" @click="formTerbuka = !formTerbuka">
                        {{ formTerbuka ? 'Tutup Form' : '+ Input Evaluasi' }}
                    </button>
                </div>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div v-if="!periodeId" class="card text-center text-sm text-zinc-400">
                    Belum ada periode evaluasi. <Link :href="route('periode.index')" class="text-violet-300 underline">Buat periode</Link> terlebih dahulu.
                </div>

                <!-- Form input -->
                <form v-if="formTerbuka && periodeId" @submit.prevent="simpan" class="card space-y-5">
                    <div class="flex items-center justify-between">
                        <h3 class="card-title">Input Evaluasi Sesi Latihan</h3>
                        <span class="text-xs text-zinc-500">Jika target pada sesi ini sudah dinilai, nilainya akan diperbarui.</span>
                    </div>
                    <div class="grid gap-4 md:grid-cols-3">
                        <div>
                            <label class="label">Sesi latihan</label>
                            <select v-model="form.jadwal_latihan_id" class="field">
                                <option v-for="j in [...jadwalList].reverse()" :key="j.id" :value="j.id">
                                    P{{ j.pertemuan_ke }} · {{ tanggal(j.tanggal) }} · {{ daftarLagu(j.materi_lagu).map((l) => l.split(' - ')[0]).join(', ') }}
                                </option>
                            </select>
                            <p v-if="form.errors.jadwal_latihan_id" class="error">{{ form.errors.jadwal_latihan_id }}</p>
                            <p v-if="!jadwalList.length" class="error">Belum ada jadwal di periode ini.</p>
                        </div>
                        <div>
                            <label class="label">Target evaluasi</label>
                            <div class="flex gap-2">
                                <button type="button" @click="form.tipe_evaluasi = 'tim'" :class="form.tipe_evaluasi === 'tim' ? 'chip-on' : 'chip-off'">Tim</button>
                                <button type="button" @click="form.tipe_evaluasi = 'sectional'" :class="form.tipe_evaluasi === 'sectional' ? 'chip-on' : 'chip-off'">Sectional</button>
                            </div>
                        </div>
                        <div v-if="form.tipe_evaluasi === 'sectional'">
                            <label class="label">Jenis suara</label>
                            <select v-model="form.jenis_suara_id" class="field">
                                <option v-for="s in jenisSuaraList" :key="s.id" :value="s.id">{{ s.nama_suara }} ({{ s.singkatan }})</option>
                            </select>
                            <p v-if="form.errors.jenis_suara_id" class="error">{{ form.errors.jenis_suara_id }}</p>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                        <div v-for="k in kriteriaList" :key="k.id" class="rounded-lg border border-zinc-800 bg-zinc-950/50 p-3">
                            <label class="label min-h-[2.25rem]" :title="k.deskripsi_rubrik">
                                <span class="text-violet-300">{{ k.kode_kriteria }}</span> {{ k.nama_kriteria }}
                            </label>
                            <input
                                v-model="form.nilai[k.id]" type="number" min="0" max="100" step="0.01" required
                                class="field text-lg font-semibold"
                                :class="form.nilai[k.id] !== '' && Number(form.nilai[k.id]) < Number(k.standar_minimum) ? '!border-red-500/70 !text-red-300' : ''"
                            />
                            <p class="mt-1 text-[11px] text-zinc-500">Standar minimum {{ k.standar_minimum }}</p>
                            <p v-if="form.errors[`nilai.${k.id}`]" class="error">{{ form.errors[`nilai.${k.id}`] }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="label">Catatan pelatih</label>
                        <textarea v-model="form.catatan_pelatih" rows="2" class="field" placeholder="Contoh: Alto sering flat di frase akhir, perlu latihan interval."></textarea>
                    </div>

                    <div class="flex items-center justify-between">
                        <p class="text-sm text-zinc-400">Rata-rata sesi: <b class="text-zinc-100">{{ rataForm === null ? '-' : angka(rataForm) }}</b></p>
                        <button type="submit" class="btn-primary" :disabled="form.processing || !jadwalList.length">
                            {{ form.processing ? 'Menyimpan & menghitung…' : 'Simpan Evaluasi' }}
                        </button>
                    </div>
                </form>

                <!-- Filter -->
                <div v-if="periodeId" class="flex flex-col gap-3 rounded-xl border border-zinc-800 bg-zinc-900/60 p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="mr-1 text-xs uppercase tracking-wider text-zinc-500">Target</span>
                        <button type="button" @click="pilihTarget('semua')" :class="target === 'semua' ? 'chip-on' : 'chip-off'">Semua</button>
                        <button type="button" @click="pilihTarget('tim')" :class="target === 'tim' ? 'chip-on' : 'chip-off'">Tim</button>
                        <button v-for="s in jenisSuaraList" :key="s.id" type="button" @click="pilihTarget(s.singkatan)" :class="target === s.singkatan ? 'chip-on' : 'chip-off'" :title="s.nama_suara">
                            {{ s.singkatan }}
                        </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs uppercase tracking-wider text-zinc-500">Pertemuan</span>
                        <select v-model="dari" @change="terapkan()" class="field w-auto py-1 text-xs">
                            <option value="">Awal</option>
                            <option v-for="p in daftarPertemuan" :key="'d' + p" :value="p">P{{ p }}</option>
                        </select>
                        <span class="text-xs text-zinc-500">s/d</span>
                        <select v-model="sampai" @change="terapkan()" class="field w-auto py-1 text-xs">
                            <option value="">Akhir</option>
                            <option v-for="p in daftarPertemuan" :key="'s' + p" :value="p">P{{ p }}</option>
                        </select>
                        <button type="button" class="btn-ghost" @click="reset">Reset</button>
                    </div>
                </div>

                <!-- Tabel riwayat -->
                <div v-if="periodeId" class="card overflow-hidden p-0">
                    <div class="flex items-center justify-between px-6 pt-5">
                        <h3 class="card-title">Riwayat Evaluasi</h3>
                        <span class="text-xs text-zinc-500">{{ evaluasiList.total }} data</span>
                    </div>
                    <div class="mt-3 overflow-x-auto">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th class="pl-6">Sesi</th>
                                    <th>Target</th>
                                    <th v-for="k in kriteriaList" :key="'h' + k.id" class="text-center" :title="k.nama_kriteria">{{ k.kode_kriteria }}</th>
                                    <th class="text-center">Rata²</th>
                                    <th>Status</th>
                                    <th class="pr-6 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!evaluasiList.data.length">
                                    <td :colspan="6 + kriteriaList.length" class="py-10 text-center text-zinc-500">Tidak ada evaluasi untuk filter ini.</td>
                                </tr>
                                <tr v-for="e in evaluasiList.data" :key="e.id" class="hover:bg-zinc-800/30">
                                    <td class="pl-6">
                                        <p class="font-semibold text-zinc-100">P{{ e.jadwal_latihan.pertemuan_ke }}</p>
                                        <p class="text-xs text-zinc-500">{{ tanggal(e.jadwal_latihan.tanggal) }}</p>
                                    </td>
                                    <td>
                                        <span class="badge" :class="e.tipe_evaluasi === 'tim' ? 'bg-violet-500/15 text-violet-300' : 'bg-sky-500/15 text-sky-300'">{{ labelTarget(e) }}</span>
                                    </td>
                                    <td v-for="k in kriteriaList" :key="e.id + '-' + k.id" class="text-center tabular-nums">
                                        <span :class="nilaiKriteria(e, k.id)?.status_ambang === 'di_bawah_standar' ? 'font-semibold text-red-300' : 'text-zinc-200'">
                                            {{ nilaiKriteria(e, k.id) ? angka(nilaiKriteria(e, k.id).nilai, 0) : '-' }}
                                        </span>
                                    </td>
                                    <td class="text-center font-semibold tabular-nums text-zinc-100">{{ angka(e.rata_rata_sesi) }}</td>
                                    <td>
                                        <span v-if="e.jumlah_peringatan" class="badge bg-amber-500/15 text-amber-300">⚠ {{ e.jumlah_peringatan }} peringatan</span>
                                        <span v-else class="badge bg-emerald-500/15 text-emerald-300">Aman</span>
                                    </td>
                                    <td class="whitespace-nowrap pr-6 text-right">
                                        <button class="btn-ghost" @click="bukaDetail(e)">Detail</button>
                                        <button class="btn-ghost" @click="bukaEdit(e)">Edit</button>
                                        <button class="btn-ghost text-red-400 hover:text-red-300" @click="hapusItem = e">Hapus</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div v-if="evaluasiList.last_page > 1" class="flex flex-wrap justify-center gap-1 border-t border-zinc-800 p-4">
                        <template v-for="(l, i) in evaluasiList.links" :key="i">
                            <Link v-if="l.url" :href="l.url" preserve-scroll class="rounded-md px-3 py-1 text-xs" :class="l.active ? 'bg-violet-600 text-white' : 'text-zinc-400 hover:bg-zinc-800'" v-html="l.label" />
                            <span v-else class="px-3 py-1 text-xs text-zinc-600" v-html="l.label"></span>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal detail -->
        <Modal :show="!!detail" max-width="4xl" @close="detail = null">
            <div v-if="detail" class="p-6">
                <div v-if="detailMemuat" class="py-16 text-center text-sm text-zinc-400">Memuat detail…</div>
                <template v-else>
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-semibold text-zinc-100">Detail Evaluasi P{{ detail.pertemuan_ke }} — {{ detail.target }}</h3>
                            <p class="text-sm text-zinc-400">{{ tanggal(detail.tanggal, true) }} · dinilai oleh {{ detail.pelatih }}</p>
                            <ul class="mt-1 space-y-0.5">
                                <li v-for="lagu in daftarLagu(detail.materi_lagu)" :key="lagu" class="text-sm text-violet-300">♪ {{ lagu }}</li>
                            </ul>
                        </div>
                        <button class="text-zinc-500 hover:text-zinc-200" @click="detail = null" aria-label="Tutup">✕</button>
                    </div>

                    <div class="mt-5 overflow-x-auto rounded-lg border border-zinc-800">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th>Kriteria</th>
                                    <th class="text-center">Nilai</th>
                                    <th class="text-center">Standar</th>
                                    <th class="text-center">WMA</th>
                                    <th class="text-center">WMA Sblm.</th>
                                    <th>Tren</th>
                                    <th>Peringatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="k in detail.kriteria" :key="k.kode">
                                    <td><span class="font-semibold text-violet-300">{{ k.kode }}</span> {{ k.nama }}</td>
                                    <td class="text-center tabular-nums" :class="k.status_ambang === 'di_bawah_standar' ? 'font-semibold text-red-300' : 'text-zinc-100'">{{ angka(k.nilai) }}</td>
                                    <td class="text-center tabular-nums text-zinc-400">{{ angka(k.standar) }}</td>
                                    <td class="text-center font-semibold tabular-nums text-zinc-100">{{ angka(k.wma) }}</td>
                                    <td class="text-center tabular-nums text-zinc-400">{{ angka(k.wma_sebelumnya) }}</td>
                                    <td><span v-if="k.status_tren" class="badge" :class="kelasTren(k.status_tren)">{{ ikonTren(k.status_tren) }} {{ k.status_tren }}</span></td>
                                    <td>
                                        <span v-if="k.peringatan_dini" class="badge bg-amber-500/15 text-amber-300">⚠ Ya</span>
                                        <span v-else class="text-xs text-zinc-500">Tidak</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <p class="mt-2 text-xs text-zinc-500">
                        Rata-rata sesi {{ angka(detail.rata_rata_sesi) }}. WMA dihitung dari maksimal {{ detail.jumlah_sesi_wma }} sesi terakhir (bobot terbesar pada sesi terbaru). Tren berubah bila selisih WMA &gt; 0,5.
                    </p>

                    <div class="mt-5">
                        <h4 class="card-title">Catatan Pelatih</h4>
                        <p class="mt-1 whitespace-pre-line text-sm text-zinc-300">{{ detail.catatan_pelatih || '—' }}</p>
                    </div>

                    <div class="mt-5">
                        <h4 class="card-title">Jejak Inferensi Forward Chaining</h4>
                        <p class="mt-1 text-xs text-zinc-500">Aturan yang terpicu saat sistem mencocokkan fakta (nilai WMA &amp; tren) dengan basis aturan.</p>
                        <p v-if="!detail.jejak_inferensi.length" class="mt-3 rounded-lg border border-zinc-800 p-4 text-sm text-zinc-400">
                            Tidak ada aturan yang terpicu — seluruh aspek memenuhi premis aman.
                        </p>
                        <ol v-else class="mt-3 space-y-2">
                            <li v-for="(j, i) in detail.jejak_inferensi" :key="i" class="rounded-lg border border-zinc-800 bg-zinc-950/60 p-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="badge bg-violet-500/20 font-mono text-violet-200">{{ j.kode_rule }}</span>
                                    <code class="text-xs text-sky-300">{{ j.kondisi_if }}</code>
                                </div>
                                <p class="mt-1.5 text-sm text-zinc-200">{{ j.kesimpulan_then }}</p>
                            </li>
                        </ol>
                    </div>
                </template>
            </div>
        </Modal>

        <!-- Modal edit -->
        <Modal :show="!!edit" max-width="2xl" @close="edit = null">
            <form v-if="edit" class="p-6" @submit.prevent="simpanEdit">
                <h3 class="text-lg font-semibold text-zinc-100">Edit Evaluasi P{{ edit.jadwal_latihan.pertemuan_ke }} — {{ labelTarget(edit) }}</h3>
                <p class="mt-1 text-sm text-zinc-400">Setelah disimpan, WMA sesi ini dan seluruh sesi sesudahnya dihitung ulang.</p>
                <div class="mt-5 grid gap-3 sm:grid-cols-2">
                    <div v-for="k in kriteriaList" :key="'e' + k.id">
                        <label class="label"><span class="text-violet-300">{{ k.kode_kriteria }}</span> {{ k.nama_kriteria }} (min {{ k.standar_minimum }})</label>
                        <input v-model="formEdit.nilai[k.id]" type="number" min="0" max="100" step="0.01" required class="field" />
                        <p v-if="formEdit.errors[`nilai.${k.id}`]" class="error">{{ formEdit.errors[`nilai.${k.id}`] }}</p>
                    </div>
                </div>
                <div class="mt-4">
                    <label class="label">Catatan pelatih</label>
                    <textarea v-model="formEdit.catatan_pelatih" rows="3" class="field"></textarea>
                </div>
                <div class="mt-6 flex justify-end gap-2">
                    <button type="button" class="btn-secondary" @click="edit = null">Batal</button>
                    <button type="submit" class="btn-primary" :disabled="formEdit.processing">Simpan Perubahan</button>
                </div>
            </form>
        </Modal>

        <ConfirmDialog
            :show="!!hapusItem"
            title="Hapus evaluasi?"
            confirm-label="Ya, hapus"
            :processing="menghapus"
            @close="hapusItem = null"
            @confirm="hapus"
        >
            <template v-if="hapusItem">
                Evaluasi <b class="text-zinc-200">P{{ hapusItem.jadwal_latihan.pertemuan_ke }} — {{ labelTarget(hapusItem) }}</b> beserta nilai kriteria, hasil WMA, dan jejak rekomendasinya akan dihapus. WMA sesi-sesi sesudahnya akan dihitung ulang.
            </template>
        </ConfirmDialog>
    </AuthenticatedLayout>
</template>
