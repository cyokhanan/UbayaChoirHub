<script setup>
import BrandLogo from '@/Components/BrandLogo.vue';
import { Link } from '@inertiajs/vue3';

defineProps({
    title: { type: String, default: '' },
    subtitle: { type: String, default: '' },
});
</script>

<template>
    <div class="relative flex min-h-screen bg-zinc-950 text-zinc-100">
        <!-- Panel identitas -->
        <aside class="relative hidden w-[46%] overflow-hidden border-r border-zinc-800 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <div class="pointer-events-none absolute -left-32 -top-32 h-96 w-96 rounded-full bg-violet-600/25 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 right-0 h-96 w-96 rounded-full bg-fuchsia-500/10 blur-3xl"></div>

            <Link href="/" class="relative"><BrandLogo size="md" tagline /></Link>

            <div class="relative">
                <p class="text-3xl font-semibold leading-tight tracking-tight text-zinc-100">
                    Setiap latihan tercatat,<br />setiap suara bertumbuh.
                </p>
                <p class="mt-4 max-w-md text-sm leading-relaxed text-zinc-400">
                    Evaluasi lima aspek lomba, pantau tren dengan Weighted Moving Average, dan dapatkan
                    rekomendasi latihan dari sistem pakar Forward Chaining — untuk tim dan setiap kelompok suara.
                </p>
                <div class="mt-8 flex gap-2">
                    <span v-for="s in ['Sopran', 'Alto', 'Tenor', 'Bass']" :key="s" class="rounded-full border border-zinc-700 px-3 py-1 text-xs text-zinc-300">{{ s }}</span>
                </div>
            </div>

            <p class="relative text-xs text-zinc-600">UKM Paduan Suara Universitas Surabaya</p>
        </aside>

        <!-- Formulir -->
        <main class="flex flex-1 flex-col items-center justify-center px-6 py-12">
            <Link href="/" class="mb-8 lg:hidden"><BrandLogo size="md" /></Link>
            <div class="w-full max-w-md">
                <div v-if="title" class="mb-6">
                    <h1 class="text-2xl font-semibold tracking-tight text-zinc-100">{{ title }}</h1>
                    <p v-if="subtitle" class="mt-1 text-sm text-zinc-400">{{ subtitle }}</p>
                </div>
                <div class="rounded-2xl border border-zinc-800 bg-zinc-900/80 p-6 shadow-xl sm:p-8">
                    <slot />
                </div>
            </div>
        </main>
    </div>
</template>
