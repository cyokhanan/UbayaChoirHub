<script setup>
import { computed, ref, watch } from 'vue';
import BrandLogo from '@/Components/BrandLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const showingNavigationDropdown = ref(false);
const isPelatih = computed(() => page.props.auth.user?.role === 'pelatih');

// Menu utama; menu pelatih disembunyikan dari anggota (rute juga dilindungi middleware role)
const menuUtama = computed(() => [
    { label: 'Dashboard', route: 'dashboard', match: 'dashboard', show: true },
    { label: 'Jadwal', route: 'jadwal.index', match: 'jadwal.*', show: isPelatih.value },
    { label: 'Evaluasi', route: 'evaluasi.index', match: 'evaluasi.*', show: isPelatih.value },
    { label: 'Aturan FC', route: 'aturan.index', match: 'aturan.*', show: isPelatih.value },
    { label: 'Laporan', route: 'laporan.index', match: 'laporan.*', show: isPelatih.value },
].filter((m) => m.show));

const menuKelola = [
    { label: 'Periode Evaluasi', route: 'periode.index', match: 'periode.*' },
    { label: 'Anggota & Suara', route: 'anggota.index', match: 'anggota.*' },
    { label: 'Kriteria Penilaian', route: 'kriteria.index', match: 'kriteria.*' },
];
const kelolaAktif = computed(() => menuKelola.some((m) => route().current(m.match)));

// Notifikasi flash dari server
const flash = ref({ success: null, error: null });
let timer = null;
watch(
    () => page.props.flash,
    (val) => {
        flash.value = { success: val?.success ?? null, error: val?.error ?? null };
        clearTimeout(timer);
        if (val?.success || val?.error) {
            timer = setTimeout(() => (flash.value = { success: null, error: null }), 6000);
        }
    },
    { immediate: true, deep: true },
);
</script>

<template>
    <div class="flex min-h-screen flex-col bg-zinc-950 text-zinc-100">
        <nav class="sticky top-0 z-30 border-b border-zinc-800 bg-zinc-900/90 backdrop-blur print:hidden">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="flex h-16 justify-between">
                    <div class="flex">
                        <div class="flex shrink-0 items-center">
                            <Link :href="route('dashboard')">
                                <BrandLogo size="sm" />
                            </Link>
                        </div>

                        <div class="hidden space-x-7 sm:-my-px sm:ms-10 lg:flex">
                            <NavLink
                                v-for="m in menuUtama"
                                :key="m.route"
                                :href="route(m.route)"
                                :active="route().current(m.match)"
                            >
                                {{ m.label }}
                            </NavLink>

                            <div v-if="isPelatih" class="flex items-center">
                                <Dropdown align="left" width="48">
                                    <template #trigger>
                                        <button
                                            type="button"
                                            class="inline-flex h-16 items-center gap-1 border-b-2 px-1 pt-1 text-sm font-medium transition"
                                            :class="kelolaAktif
                                                ? 'border-violet-400 text-white'
                                                : 'border-transparent text-zinc-400 hover:border-zinc-600 hover:text-zinc-100'"
                                        >
                                            Kelola
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                        </button>
                                    </template>
                                    <template #content>
                                        <DropdownLink v-for="m in menuKelola" :key="m.route" :href="route(m.route)">
                                            {{ m.label }}
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>
                    </div>

                    <div class="hidden lg:ms-6 lg:flex lg:items-center">
                        <span
                            class="badge me-3"
                            :class="isPelatih ? 'bg-violet-500/15 text-violet-300' : 'bg-sky-500/15 text-sky-300'"
                        >
                            {{ isPelatih ? 'Pelatih' : 'Anggota' }}
                        </span>
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-lg border border-zinc-700 bg-zinc-900 px-3 py-2 text-sm font-medium leading-4 text-zinc-200 transition hover:border-zinc-600 hover:text-white focus:outline-none"
                                >
                                    {{ $page.props.auth.user.name }}
                                    <svg class="-me-0.5 ms-2 h-4 w-4 text-zinc-400" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" /></svg>
                                </button>
                            </template>
                            <template #content>
                                <DropdownLink :href="route('profile.edit')">Profil</DropdownLink>
                                <DropdownLink :href="route('logout')" method="post" as="button">Keluar</DropdownLink>
                            </template>
                        </Dropdown>
                    </div>

                    <div class="-me-2 flex items-center lg:hidden">
                        <button
                            @click="showingNavigationDropdown = !showingNavigationDropdown"
                            class="inline-flex items-center justify-center rounded-md p-2 text-zinc-400 transition hover:bg-zinc-800 hover:text-zinc-200 focus:outline-none"
                            aria-label="Buka menu"
                        >
                            <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                <path v-if="!showingNavigationDropdown" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                <path v-else stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <div :class="showingNavigationDropdown ? 'block' : 'hidden'" class="border-t border-zinc-800 bg-zinc-900 lg:hidden">
                <div class="space-y-1 pb-3 pt-2">
                    <ResponsiveNavLink
                        v-for="m in menuUtama"
                        :key="'r-' + m.route"
                        :href="route(m.route)"
                        :active="route().current(m.match)"
                    >
                        {{ m.label }}
                    </ResponsiveNavLink>
                    <template v-if="isPelatih">
                        <p class="px-4 pt-3 text-xs uppercase tracking-wider text-zinc-500">Kelola</p>
                        <ResponsiveNavLink
                            v-for="m in menuKelola"
                            :key="'rk-' + m.route"
                            :href="route(m.route)"
                            :active="route().current(m.match)"
                        >
                            {{ m.label }}
                        </ResponsiveNavLink>
                    </template>
                </div>
                <div class="border-t border-zinc-800 pb-1 pt-4">
                    <div class="px-4">
                        <div class="text-base font-medium text-zinc-100">{{ $page.props.auth.user.name }}</div>
                        <div class="text-sm font-medium text-zinc-400">{{ $page.props.auth.user.email }}</div>
                    </div>
                    <div class="mt-3 space-y-1">
                        <ResponsiveNavLink :href="route('profile.edit')">Profil</ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('logout')" method="post" as="button">Keluar</ResponsiveNavLink>
                    </div>
                </div>
            </div>
        </nav>

        <header v-if="$slots.header" class="border-b border-zinc-800/60 bg-zinc-950 print:hidden">
            <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                <slot name="header" />
            </div>
        </header>

        <!-- Notifikasi -->
        <div class="pointer-events-none fixed inset-x-0 top-20 z-40 flex flex-col items-center gap-2 px-4 print:hidden">
            <Transition
                enter-active-class="transition duration-200" enter-from-class="opacity-0 -translate-y-2"
                leave-active-class="transition duration-150" leave-to-class="opacity-0"
            >
                <div
                    v-if="flash.success"
                    class="pointer-events-auto flex max-w-xl items-start gap-3 rounded-lg border border-emerald-500/40 bg-zinc-900 px-4 py-3 text-sm text-emerald-300 shadow-xl"
                >
                    <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-emerald-400"></span>
                    <span class="flex-1">{{ flash.success }}</span>
                    <button class="text-zinc-500 hover:text-zinc-300" @click="flash.success = null" aria-label="Tutup">✕</button>
                </div>
            </Transition>
            <Transition
                enter-active-class="transition duration-200" enter-from-class="opacity-0 -translate-y-2"
                leave-active-class="transition duration-150" leave-to-class="opacity-0"
            >
                <div
                    v-if="flash.error"
                    class="pointer-events-auto flex max-w-xl items-start gap-3 rounded-lg border border-red-500/40 bg-zinc-900 px-4 py-3 text-sm text-red-300 shadow-xl"
                >
                    <span class="mt-0.5 h-2 w-2 shrink-0 rounded-full bg-red-400"></span>
                    <span class="flex-1">{{ flash.error }}</span>
                    <button class="text-zinc-500 hover:text-zinc-300" @click="flash.error = null" aria-label="Tutup">✕</button>
                </div>
            </Transition>
        </div>

        <main class="flex-1">
            <slot />
        </main>

        <footer class="border-t border-zinc-900 py-6 text-center text-xs text-zinc-600 print:hidden">
            UbayaChoirHub · UKM Paduan Suara Universitas Surabaya
        </footer>
    </div>
</template>
