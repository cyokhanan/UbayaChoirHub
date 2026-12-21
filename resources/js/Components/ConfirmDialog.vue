<script setup>
import Modal from '@/Components/Modal.vue';

defineProps({
    show: Boolean,
    title: { type: String, default: 'Konfirmasi' },
    message: { type: String, default: '' },
    confirmLabel: { type: String, default: 'Ya, lanjutkan' },
    danger: { type: Boolean, default: true },
    processing: Boolean,
});
defineEmits(['confirm', 'close']);
</script>

<template>
    <Modal :show="show" max-width="md" @close="$emit('close')">
        <div class="p-6">
            <div class="flex items-start gap-4">
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full"
                    :class="danger ? 'bg-red-500/15 text-red-400' : 'bg-violet-500/15 text-violet-300'"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-semibold text-zinc-100">{{ title }}</h3>
                    <p class="mt-1.5 text-sm text-zinc-400"><slot>{{ message }}</slot></p>
                </div>
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <button type="button" class="btn-secondary" @click="$emit('close')">Batal</button>
                <button
                    type="button"
                    :class="danger ? 'btn-danger' : 'btn-primary'"
                    :disabled="processing"
                    @click="$emit('confirm')"
                >
                    {{ confirmLabel }}
                </button>
            </div>
        </div>
    </Modal>
</template>
