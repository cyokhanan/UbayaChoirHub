<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    canLogin: { type: Boolean },
    canRegister: { type: Boolean },
    laravelVersion: { type: String, required: false },
    phpVersion: { type: String, required: false },
});

const fitur = [
    {
        judul: 'Evaluasi 5 Aspek Lomba',
        isi: 'Intonation & Chording, Tone Quality, Interpretation, Programme Literature, dan Overall Impression dinilai per sesi untuk tim maupun SATB.',
        ikon: 'M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z',
    },
    {
        judul: 'Tren Weighted Moving Average',
        isi: 'Sesi terbaru diberi bobot terbesar sehingga grafik mencerminkan kesiapan vokal terkini, lengkap dengan status naik, stabil, atau menurun.',
        ikon: 'M3 17l6-6 4 4 8-8M14 7h7v7',
    },
    {
        judul: 'Peringatan Dini',
        isi: 'Sistem memberi tanda begitu tren menurun atau nilai WMA jatuh di bawah standar minimum, sebelum masalah terbawa ke panggung lomba.',
        ikon: 'M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z',
    },
    {
        judul: 'Rekomendasi Forward Chaining',
        isi: 'Basis aturan IF–THEN dari pengetahuan pelatih menghasilkan saran latihan spesifik, dengan jejak inferensi yang bisa ditelusuri.',
        ikon: 'M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z',
    },
];

const alur = ['Susun jadwal latihan', 'Nilai sesi per target', 'WMA & tren dihitung', 'Rekomendasi muncul'];
</script>

<template>
    <Head title="Selamat Datang" />

    <div class="relative min-h-screen overflow-hidden bg-zinc-950 text-zinc-100">
        <div class="pointer-events-none absolute -top-40 left-1/2 h-[32rem] w-[52rem] -translate-x-1/2 rounded-full bg-violet-600/20 blur-3xl"></div>

        <header class="relative mx-auto flex max-w-7xl items-center justify-between px-6 py-6 lg:px-8">
            <BrandLogo size="md" />
            <nav v-if="canLogin" class="flex items-center gap-2">
                <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="btn-primary">Buka Dashboard</Link>
                <template v-else>
                    <Link :href="route('login')" class="btn-ghost px-4 py-2 text-sm">Masuk</Link>
                    <Link v-if="canRegister" :href="route('register')" class="btn-primary">Daftar Anggota</Link>
                </template>
            </nav>
        </header>

        <main class="relative">
            <!-- Hero -->
            <section class="mx-auto max-w-7xl px-6 pb-20 pt-12 text-center lg:px-8 lg:pt-20">
                <ApplicationLogo class="mx-auto h-20 w-20 drop-shadow-[0_10px_40px_rgba(139,92,246,0.45)]" />
                <p class="mt-8 text-xs font-semibold uppercase tracking-[0.25em] text-violet-300">UKM Paduan Suara Universitas Surabaya</p>
                <h1 class="mx-auto mt-4 max-w-3xl text-4xl font-semibold leading-tight tracking-tight sm:text-5xl">
                    Evaluasi performa &amp; rekomendasi latihan
                    <span class="bg-gradient-to-r from-violet-300 to-fuchsia-400 bg-clip-text text-transparent">menuju panggung kompetisi</span>
                </h1>
                <p class="mx-auto mt-6 max-w-2xl text-base leading-relaxed text-zinc-400">
                    UbayaChoirHub membantu pelatih mencatat penilaian setiap sesi, memantau tren tim dan kelompok suara
                    secara objektif, serta memberi saran latihan yang terarah untuk setiap anggota.
                </p>
                <div class="mt-10 flex flex-wrap justify-center gap-3">
                    <Link v-if="$page.props.auth.user" :href="route('dashboard')" class="btn-primary px-6 py-3 text-base">Buka Dashboard</Link>
                    <template v-else-if="canLogin">
                        <Link :href="route('login')" class="btn-primary px-6 py-3 text-base">Masuk</Link>
                        <Link v-if="canRegister" :href="route('register')" class="btn-secondary px-6 py-3 text-base">Daftar sebagai Anggota</Link>
                    </template>
                </div>

                <ol class="mx-auto mt-16 flex max-w-5xl flex-wrap items-center justify-center gap-x-3 gap-y-3 text-sm text-zinc-400">
                    <template v-for="(a, i) in alur" :key="a">
                        <li class="flex items-center gap-2 rounded-full border border-zinc-800 bg-zinc-900/70 px-4 py-2">
                            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-violet-600 text-[11px] font-semibold text-white">{{ i + 1 }}</span>
                            {{ a }}
                        </li>
                        <li v-if="i < alur.length - 1" class="hidden text-zinc-600 sm:block" aria-hidden="true">→</li>
                    </template>
                </ol>
            </section>

            <!-- Fitur -->
            <section class="mx-auto grid max-w-7xl gap-4 px-6 pb-24 sm:grid-cols-2 lg:grid-cols-4 lg:px-8">
                <div v-for="f in fitur" :key="f.judul" class="rounded-2xl border border-zinc-800 bg-zinc-900/70 p-6 transition hover:border-violet-500/40">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-violet-500/15 text-violet-300">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" :d="f.ikon" />
                        </svg>
                    </div>
                    <h3 class="mt-4 text-base font-semibold text-zinc-100">{{ f.judul }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-zinc-400">{{ f.isi }}</p>
                </div>
            </section>
        </main>

        <footer class="relative border-t border-zinc-900 py-8 text-center text-xs text-zinc-600">
            UbayaChoirHub · Tugas Akhir Teknik Informatika Universitas Surabaya
        </footer>
    </div>
</template>
