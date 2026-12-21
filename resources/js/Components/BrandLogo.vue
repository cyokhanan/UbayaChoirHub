<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';

defineProps({
    size: { type: String, default: 'md' }, // sm | md | lg
    tagline: { type: Boolean, default: false },
});
</script>

<template>
    <span class="inline-flex items-center gap-2.5">
        <ApplicationLogo
            :class="{ 'h-8 w-8': size === 'sm', 'h-9 w-9': size === 'md', 'h-14 w-14': size === 'lg' }"
            class="shrink-0 drop-shadow-[0_4px_12px_rgba(139,92,246,0.35)]"
        />
        <span class="flex flex-col leading-none">
            <span
                class="font-semibold tracking-tight text-zinc-100"
                :class="{ 'text-base': size === 'sm', 'text-lg': size === 'md', 'text-3xl': size === 'lg' }"
            >
                Ubaya<span class="bg-gradient-to-r from-violet-300 to-violet-500 bg-clip-text text-transparent">Choir</span>Hub
            </span>
            <span
                v-if="tagline"
                class="mt-1 text-[11px] font-medium uppercase tracking-[0.18em] text-zinc-500"
                :class="{ 'text-xs': size === 'lg' }"
            >
                Evaluasi &amp; Rekomendasi Latihan
            </span>
        </span>
    </span>
</template>
