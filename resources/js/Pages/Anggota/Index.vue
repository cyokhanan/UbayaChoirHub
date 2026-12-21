<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ref, watch } from 'vue';

const props = defineProps({
    anggotaList: Array,
    jenisSuaraList: Array,
    rekap: Array,
    belumLengkap: Number,
    filters: Object,
});

const fSuara = ref(props.filters?.suara ?? '');
const fStatus = ref(props.filters?.status ?? '');
const fCari = ref(props.filters?.cari ?? '');
const terapkan = () => {
    const params = {};
    if (fSuara.value) params.suara = fSuara.value;
    if (fStatus.value) params.status = fStatus.value;
    if (fCari.value) params.cari = fCari.value;
    router.get(route('anggota.index'), params, { preserveState: true, preserveScroll: true, replace: true });
};
let t = null;
watch(fCari, () => {
    clearTimeout(t);
    t = setTimeout(terapkan, 350);
});
const pilihSuara = (s) => {
    fSuara.value = s;
    terapkan();
};

const edit = ref(null);
const form = useForm({ jenis_suara_id: '', nrp: '', angkatan: new Date().getFullYear(), status_aktif: 'aktif' });
const bukaEdit = (row) => {
    edit.value = row;
    form.clearErrors();
    Object.assign(form, {
        jenis_suara_id: row.anggota?.jenis_suara_id ?? props.jenisSuaraList[0]?.id,
        nrp: row.anggota?.nrp ?? (row.email.split('@')[0].match(/^\d+$/) ? row.email.split('@')[0] : ''),
        angkatan: row.anggota?.angkatan ?? new Date().getFullYear(),
        status_aktif: row.anggota?.status_aktif ?? 'aktif',
    });
};
const simpan = () => form.put(route('anggota.update', edit.value.user_id), {
    preserveScroll: true,
    onSuccess: () => (edit.value = null),
});
const toggleStatus = (row) => router.patch(route('anggota.status', row.user_id), {}, { preserveScroll: true });

// Ganti suara cepat langsung dari tabel
const gantiSuara = (row, id) => router.put(route('anggota.update', row.user_id), {
    jenis_suara_id: id,
    nrp: row.anggota.nrp,
    angkatan: row.anggota.angkatan,
    status_aktif: row.anggota.status_aktif,
}, { preserveScroll: true });

const warnaSuara = { S: 'text-pink-300', A: 'text-amber-300', T: 'text-sky-300', B: 'text-emerald-300' };
</script>

<template>
    <Head title="Anggota & Jenis Suara" />

    <AuthenticatedLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold text-zinc-100">Anggota &amp; Jenis Suara</h2>
                <p class="text-sm text-zinc-400">Kelola status keaktifan dan pembagian suara SATB anggota tim kompetisi.</p>
            </div>
        </template>

        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- Rekap SATB -->
                <div class="grid grid-cols-2 gap-4 md:grid-cols-4">
                    <button
                        v-for="r in rekap" :key="r.singkatan" type="button"
                        class="card p-5 text-left transition hover:border-zinc-700"
                        :class="fSuara === r.singkatan ? 'border-violet-500/60' : ''"
                        @click="pilihSuara(fSuara === r.singkatan ? '' : r.singkatan)"
                    >
                        <p class="text-xs uppercase tracking-wider text-zinc-500">{{ r.nama_suara }}</p>
                        <p class="mt-2 text-3xl font-semibold" :class="warnaSuara[r.singkatan]">{{ r.aktif }}</p>
                        <p class="text-xs text-zinc-500">aktif<span v-if="r.nonaktif"> · {{ r.nonaktif }} nonaktif</span></p>
                    </button>
                </div>

                <div v-if="belumLengkap" class="flex items-center justify-between rounded-xl border border-amber-500/30 bg-amber-500/10 p-4 text-sm text-amber-200">
                    <span>{{ belumLengkap }} akun anggota belum memiliki data suara/NRP (misalnya hasil registrasi mandiri).</span>
                    <button class="btn-ghost text-amber-200" @click="pilihSuara('belum')">Tampilkan</button>
                </div>

                <div class="flex flex-col gap-3 rounded-xl border border-zinc-800 bg-zinc-900/60 p-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="mr-1 text-xs uppercase tracking-wider text-zinc-500">Suara</span>
                        <button type="button" @click="pilihSuara('')" :class="!fSuara ? 'chip-on' : 'chip-off'">Semua</button>
                        <button v-for="s in jenisSuaraList" :key="s.id" type="button" @click="pilihSuara(s.singkatan)" :class="fSuara === s.singkatan ? 'chip-on' : 'chip-off'">{{ s.nama_suara }}</button>
                        <button type="button" @click="pilihSuara('belum')" :class="fSuara === 'belum' ? 'chip-on' : 'chip-off'">Belum diatur</button>
                    </div>
                    <div class="flex items-center gap-2">
                        <select v-model="fStatus" @change="terapkan" class="field w-auto py-1.5 text-xs">
                            <option value="">Semua status</option>
                            <option value="aktif">Aktif</option>
                            <option value="nonaktif">Nonaktif</option>
                        </select>
                        <input v-model="fCari" type="search" placeholder="Cari nama / NRP / email…" class="field w-60 py-1.5 text-xs" />
                    </div>
                </div>

                <div class="card overflow-hidden p-0">
                    <div class="px-6 pt-5"><h3 class="card-title">{{ anggotaList.length }} anggota</h3></div>
                    <div class="mt-3 overflow-x-auto">
                        <table class="tbl">
                            <thead>
                                <tr>
                                    <th class="pl-6">Nama</th>
                                    <th>NRP</th>
                                    <th>Angkatan</th>
                                    <th>Jenis Suara</th>
                                    <th>Status</th>
                                    <th class="pr-6 text-right">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="!anggotaList.length">
                                    <td colspan="6" class="py-10 text-center text-zinc-500">Tidak ada anggota yang cocok.</td>
                                </tr>
                                <tr v-for="row in anggotaList" :key="row.user_id" class="hover:bg-zinc-800/30">
                                    <td class="pl-6">
                                        <p class="font-medium text-zinc-100">{{ row.name }}</p>
                                        <p class="text-xs text-zinc-500">{{ row.email }}</p>
                                    </td>
                                    <td class="font-mono text-xs">{{ row.anggota?.nrp ?? '—' }}</td>
                                    <td>{{ row.anggota?.angkatan ?? '—' }}</td>
                                    <td>
                                        <select
                                            v-if="row.anggota"
                                            :value="row.anggota.jenis_suara_id"
                                            @change="gantiSuara(row, Number($event.target.value))"
                                            class="field w-auto py-1 text-xs font-semibold"
                                            :class="warnaSuara[row.anggota.singkatan]"
                                        >
                                            <option v-for="s in jenisSuaraList" :key="s.id" :value="s.id">{{ s.nama_suara }}</option>
                                        </select>
                                        <span v-else class="badge bg-amber-500/15 text-amber-300">Belum diatur</span>
                                    </td>
                                    <td>
                                        <button
                                            v-if="row.anggota"
                                            class="badge"
                                            :class="row.anggota.status_aktif === 'aktif' ? 'bg-emerald-500/15 text-emerald-300' : 'bg-zinc-700/60 text-zinc-400'"
                                            title="Klik untuk mengubah status"
                                            @click="toggleStatus(row)"
                                        >
                                            {{ row.anggota.status_aktif === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                                        </button>
                                    </td>
                                    <td class="pr-6 text-right">
                                        <button class="btn-ghost" @click="bukaEdit(row)">{{ row.anggota ? 'Edit' : 'Lengkapi' }}</button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="!!edit" max-width="md" @close="edit = null">
            <form v-if="edit" class="p-6" @submit.prevent="simpan">
                <h3 class="text-lg font-semibold text-zinc-100">{{ edit.name }}</h3>
                <p class="text-sm text-zinc-400">{{ edit.email }}</p>
                <div class="mt-5 space-y-4">
                    <div>
                        <label class="label">Jenis suara</label>
                        <div class="grid grid-cols-4 gap-2">
                            <button
                                v-for="s in jenisSuaraList" :key="s.id" type="button"
                                @click="form.jenis_suara_id = s.id"
                                :class="form.jenis_suara_id === s.id ? 'chip-on' : 'chip-off'"
                            >
                                {{ s.nama_suara }}
                            </button>
                        </div>
                        <p v-if="form.errors.jenis_suara_id" class="error">{{ form.errors.jenis_suara_id }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="label">NRP</label>
                            <input v-model="form.nrp" type="text" class="field font-mono" required />
                            <p v-if="form.errors.nrp" class="error">{{ form.errors.nrp }}</p>
                        </div>
                        <div>
                            <label class="label">Angkatan</label>
                            <input v-model.number="form.angkatan" type="number" min="1990" max="2100" class="field" required />
                            <p v-if="form.errors.angkatan" class="error">{{ form.errors.angkatan }}</p>
                        </div>
                    </div>
                    <div>
                        <label class="label">Status</label>
                        <div class="flex gap-2">
                            <button type="button" @click="form.status_aktif = 'aktif'" :class="form.status_aktif === 'aktif' ? 'chip-on' : 'chip-off'">Aktif</button>
                            <button type="button" @click="form.status_aktif = 'nonaktif'" :class="form.status_aktif === 'nonaktif' ? 'chip-on' : 'chip-off'">Nonaktif</button>
                        </div>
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
