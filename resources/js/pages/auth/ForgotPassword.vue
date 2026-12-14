<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';
import { LoaderCircle, Mail } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

defineProps<{
    status?: string;
}>();

const form = useForm({
    email: '',
});

// Drives the card's fade-up entrance using Tailwind transition classes only
const ready = ref(false);
onMounted(() => requestAnimationFrame(() => (ready.value = true)));

const submit = () => {
    form.post(route('password.email'));
};
</script>

<template>
    <Head title="Forgot password" />

    <!-- Full-page gradient background -->
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-[#1a2980] via-[#1f6fa5] to-[#26d0ce] p-4">
        <!-- Decorative shapes -->
        <div class="pointer-events-none absolute -top-24 -left-24 h-96 w-96 animate-pulse rounded-full bg-white/10 blur-3xl [animation-duration:7s] motion-reduce:animate-none"></div>
        <div class="pointer-events-none absolute -right-24 -bottom-24 h-[28rem] w-[28rem] animate-pulse rounded-full bg-cyan-300/20 blur-3xl [animation-duration:9s] motion-reduce:animate-none"></div>
        <div class="pointer-events-none absolute top-1/3 right-1/4 h-40 w-40 animate-pulse rounded-full bg-white/10 blur-2xl [animation-duration:5s] motion-reduce:animate-none"></div>

        <!-- Card -->
        <div
            class="relative w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl shadow-blue-950/40 ring-1 ring-white/30 transition-all duration-700 ease-out motion-reduce:transition-none"
            :class="ready ? 'translate-y-0 scale-100 opacity-100' : 'translate-y-6 scale-[0.98] opacity-0'"
        >
            <!-- Header -->
            <div class="relative bg-gradient-to-br from-[#1a2980] to-[#26d0ce] px-6 pt-8 pb-7 text-center text-white">
                <div class="pointer-events-none absolute -top-10 -right-10 h-32 w-32 rounded-full bg-white/10"></div>
                <div class="pointer-events-none absolute -bottom-12 -left-8 h-28 w-28 rounded-full bg-white/10"></div>

                <div class="relative mx-auto mb-3 grid h-16 w-16 place-items-center overflow-hidden rounded-full bg-white shadow-inner ring-4 ring-white/25">
                    <AppLogoIcon class="h-full w-full scale-[1.3]" />
                </div>
                <h1 class="relative text-2xl font-bold tracking-wide">FORGOT PASSWORD</h1>
                <p class="relative mt-1 text-sm text-white/85">Enter your email to receive a password reset link</p>
            </div>

            <!-- Body -->
            <div class="px-7 pt-7 pb-6">
                <div
                    v-if="status"
                    class="mb-5 rounded-lg bg-blue-50 px-3 py-2 text-center text-sm font-medium text-blue-700 ring-1 ring-blue-200"
                >
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="flex flex-col gap-5">
                    <!-- Email -->
                    <div class="grid gap-2">
                        <Label for="email" class="text-sm font-semibold text-slate-700">Email address</Label>
                        <div class="group relative">
                            <Mail
                                class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400 transition-colors group-focus-within:text-blue-600"
                            />
                            <Input
                                id="email"
                                type="email"
                                name="email"
                                autocomplete="off"
                                v-model="form.email"
                                required
                                autofocus
                                placeholder="Enter your email"
                                class="h-11 rounded-xl border-slate-200 bg-slate-50 pl-10 transition focus-visible:border-blue-600 focus-visible:bg-white focus-visible:ring-4 focus-visible:ring-blue-500/20"
                            />
                        </div>
                        <InputError :message="form.errors.email" />
                    </div>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="group relative flex h-12 w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-[#1a2980] to-[#26d0ce] text-sm font-bold tracking-widest text-white uppercase shadow-lg shadow-blue-900/30 transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:ring-4 focus-visible:ring-blue-500/40 focus-visible:outline-none active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 w-1/3 -translate-x-full -skew-x-12 bg-white/25 transition-transform duration-700 ease-out group-hover:translate-x-[450%] motion-reduce:hidden"
                        ></span>
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        {{ form.processing ? 'Sending...' : 'Email reset link' }}
                    </button>
                </form>

                <p class="mt-5 text-center text-sm text-slate-500">
                    Or, return to
                    <TextLink :href="route('login')" class="font-medium text-blue-700 hover:text-blue-900">log in</TextLink>
                </p>

                <p class="mt-5 text-center text-xs text-slate-400">© {{ new Date().getFullYear() }} MUHOKO DAIRY. All rights reserved.</p>
            </div>
        </div>
    </div>
</template>