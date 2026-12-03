<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import TextLink from '@/components/TextLink.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, EyeOff, LoaderCircle, Lock, Mail } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const showPassword = ref(false);

// Drives the card's fade-up entrance using Tailwind transition classes only
const ready = ref(false);
onMounted(() => requestAnimationFrame(() => (ready.value = true)));

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Sign in" />

    <!-- Full-page gradient background -->
    <div class="relative flex min-h-screen items-center justify-center overflow-hidden bg-gradient-to-br from-[#1a2980] via-[#1f6fa5] to-[#26d0ce] p-4">
        <!-- Decorative shapes (Tailwind animate-pulse, slowed with arbitrary durations) -->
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

                <div
                    class="relative mx-auto mb-3 grid h-16 w-16 place-items-center rounded-full bg-white/20 text-4xl shadow-inner ring-4 ring-white/25 backdrop-blur-sm transition duration-300 hover:scale-110 hover:-rotate-6"
                >
                    <span role="img" aria-label="Cow"></span>
                </div>
                <h1 class="relative text-2xl font-bold tracking-wide">MUHOKO DAIRY</h1>
                <p class="relative mt-1 text-sm text-white/85">Secure System Access</p>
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
                                required
                                autofocus
                                :tabindex="1"
                                autocomplete="email"
                                v-model="form.email"
                                placeholder="Enter your email"
                                class="h-11 rounded-xl border-slate-200 bg-slate-50 pl-10 transition focus-visible:border-blue-600 focus-visible:bg-white focus-visible:ring-4 focus-visible:ring-blue-500/20"
                            />
                        </div>
                        <InputError :message="form.errors.email" />
                    </div>

                    <!-- Password -->
                    <div class="grid gap-2">
                        <div class="flex items-center justify-between">
                            <Label for="password" class="text-sm font-semibold text-slate-700">Password</Label>
                            <TextLink
                                v-if="canResetPassword"
                                :href="route('password.request')"
                                class="text-xs font-medium text-blue-700 hover:text-blue-900"
                                :tabindex="5"
                            >
                                Forgot password?
                            </TextLink>
                        </div>
                        <div class="group relative">
                            <Lock
                                class="pointer-events-none absolute top-1/2 left-3.5 h-4 w-4 -translate-y-1/2 text-slate-400 transition-colors group-focus-within:text-blue-600"
                            />
                            <Input
                                id="password"
                                :type="showPassword ? 'text' : 'password'"
                                required
                                :tabindex="2"
                                autocomplete="current-password"
                                v-model="form.password"
                                placeholder="Enter your password"
                                class="h-11 rounded-xl border-slate-200 bg-slate-50 pr-11 pl-10 transition focus-visible:border-blue-600 focus-visible:bg-white focus-visible:ring-4 focus-visible:ring-blue-500/20"
                            />
                            <button
                                type="button"
                                class="absolute top-1/2 right-3 -translate-y-1/2 rounded-md p-1 text-[#1a2980] hover:bg-blue-50"
                                :aria-label="showPassword ? 'Hide password' : 'Show password'"
                                tabindex="-1"
                                @click="showPassword = !showPassword"
                            >
                                <EyeOff v-if="showPassword" class="h-4 w-4" />
                                <Eye v-else class="h-4 w-4" />
                            </button>
                        </div>
                        <InputError :message="form.errors.password" />
                    </div>

                    <!-- Remember me -->
                    <Label for="remember" class="flex cursor-pointer items-center gap-3 text-sm text-slate-600">
                        <Checkbox
                            id="remember"
                            v-model:checked="form.remember"
                            :tabindex="3"
                            class="border-blue-300 data-[state=checked]:border-blue-700 data-[state=checked]:bg-blue-700"
                        />
                        <span>Keep me signed in</span>
                    </Label>

                    <!-- Submit -->
                    <button
                        type="submit"
                        :tabindex="4"
                        :disabled="form.processing"
                        class="group relative mt-1 flex h-12 w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-[#1a2980] to-[#26d0ce] text-sm font-bold tracking-widest text-white uppercase shadow-lg shadow-blue-900/30 transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:ring-4 focus-visible:ring-blue-500/40 focus-visible:outline-none active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        <!-- Shine sweep: slides across on hover using transform transitions -->
                        <span
                            class="pointer-events-none absolute inset-y-0 left-0 w-1/3 -translate-x-full -skew-x-12 bg-white/25 transition-transform duration-700 ease-out group-hover:translate-x-[450%] motion-reduce:hidden"
                        ></span>
                        <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                        {{ form.processing ? 'Signing in...' : 'Sign in' }}
                    </button>
                </form>

                <p class="mt-6 text-center text-xs text-slate-400">© {{ new Date().getFullYear() }} MUHOKO DAIRY. All rights reserved.</p>
            </div>
        </div>
    </div>
</template>