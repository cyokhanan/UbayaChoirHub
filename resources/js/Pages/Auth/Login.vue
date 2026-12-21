<script setup>
import Checkbox from '@/Components/Checkbox.vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

defineProps({
    canResetPassword: { type: Boolean },
    status: { type: String },
});

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout title="Masuk ke UbayaChoirHub" subtitle="Gunakan akun pelatih atau anggota tim paduan suara.">
        <Head title="Masuk" />

        <div v-if="status" class="mb-4 rounded-lg bg-emerald-500/10 p-3 text-sm font-medium text-emerald-300">
            {{ status }}
        </div>

        <form @submit.prevent="submit" class="space-y-5">
            <div>
                <InputLabel for="email" value="Email" />
                <TextInput id="email" type="email" class="mt-1 block w-full" v-model="form.email" required autofocus autocomplete="username" placeholder="nama@ubayachoir.test" />
                <InputError class="mt-2" :message="form.errors.email" />
            </div>

            <div>
                <div class="flex items-center justify-between">
                    <InputLabel for="password" value="Kata sandi" />
                    <Link v-if="canResetPassword" :href="route('password.request')" class="text-xs text-violet-300 hover:text-violet-200">
                        Lupa kata sandi?
                    </Link>
                </div>
                <TextInput id="password" type="password" class="mt-1 block w-full" v-model="form.password" required autocomplete="current-password" />
                <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <label class="flex items-center">
                <Checkbox name="remember" v-model:checked="form.remember" />
                <span class="ms-2 text-sm text-zinc-400">Ingat saya</span>
            </label>

            <button type="submit" class="btn-primary w-full py-2.5" :disabled="form.processing">
                {{ form.processing ? 'Memproses…' : 'Masuk' }}
            </button>

            <p class="text-center text-sm text-zinc-500">
                Anggota baru?
                <Link :href="route('register')" class="font-medium text-violet-300 hover:text-violet-200">Daftar akun</Link>
            </p>
        </form>
    </GuestLayout>
</template>
