<script setup lang="ts">
import ChristmasDecor from '@/components/ChristmasDecor.vue';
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

// Drives the page's single fade-up entrance using Tailwind transition classes only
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

    <!-- Mobile/tablet: full-page gradient with a centred card. Desktop: split screen. -->
    <div
        class="relative flex min-h-screen min-h-dvh overflow-hidden bg-gradient-to-br from-[#1a2980] via-[#1f6fa5] to-[#26d0ce] lg:bg-none lg:bg-white"
    >
        <!-- Seasonal lights, snow and greeting (shows 1 Dec to 5 Jan only) -->
        <ChristmasDecor />

        <!-- Decorative glows (mobile/tablet only; the desktop brand panel has its own) -->
        <div
            class="pointer-events-none absolute -top-24 -left-24 h-72 w-72 animate-pulse rounded-full bg-white/10 blur-3xl [animation-duration:7s] motion-reduce:animate-none sm:h-96 sm:w-96 lg:hidden"
        ></div>
        <div
            class="pointer-events-none absolute -right-24 -bottom-24 h-80 w-80 animate-pulse rounded-full bg-cyan-300/20 blur-3xl [animation-duration:9s] motion-reduce:animate-none sm:h-[28rem] sm:w-[28rem] lg:hidden"
        ></div>

        <!-- ============ Brand panel (desktop only) ============ -->
        <aside
            class="relative hidden w-[46%] max-w-[44rem] shrink-0 flex-col items-center justify-center overflow-hidden bg-gradient-to-br from-[#1a2980] via-[#1f6fa5] to-[#26d0ce] px-12 text-center text-white lg:flex xl:px-16"
        >
            <div
                class="pointer-events-none absolute -top-28 -left-28 h-96 w-96 animate-pulse rounded-full bg-white/10 blur-3xl [animation-duration:7s] motion-reduce:animate-none"
            ></div>
            <div
                class="pointer-events-none absolute -right-28 -bottom-28 h-[30rem] w-[30rem] animate-pulse rounded-full bg-cyan-300/20 blur-3xl [animation-duration:9s] motion-reduce:animate-none"
            ></div>
            <div class="pointer-events-none absolute top-1/3 right-12 h-40 w-40 rounded-full bg-white/10 blur-2xl"></div>

            <div
                class="relative flex flex-col items-center transition-all duration-700 ease-out motion-reduce:transition-none"
                :class="ready ? 'translate-y-0 opacity-100' : 'translate-y-4 opacity-0'"
            >
                <div class="grid h-60 w-60 place-items-center overflow-hidden rounded-full bg-white shadow-2xl shadow-blue-950/30 ring-8 ring-white/20 xl:h-72 xl:w-72">
                    <img
                        src="/images/muhoko-logo.jpg"
                        alt="Muhoko Dairy Farm logo"
                        class="h-full w-full scale-[1.3] object-contain"
                    />
                </div>

                <h1 class="mt-10 text-3xl font-bold tracking-wide xl:text-4xl">MUHOKO DAIRY</h1>
                <p class="mt-3 max-w-sm text-base leading-relaxed text-white/85">
                    Manage milk production, sales and farm records in one secure place.
                </p>
            </div>

            <p class="absolute bottom-6 text-xs text-white/70">© {{ new Date().getFullYear() }} MUHOKO DAIRY. All rights reserved.</p>
        </aside>

        <!-- ============ Form side ============ -->
        <main class="relative flex flex-1 items-center justify-center p-4 sm:p-8 lg:bg-slate-50 lg:p-12">
            <div
                class="w-full max-w-md overflow-hidden rounded-2xl bg-white shadow-2xl shadow-blue-950/40 ring-1 ring-white/30 transition-all duration-700 ease-out motion-reduce:transition-none lg:max-w-[26rem] lg:overflow-visible lg:rounded-none lg:bg-transparent lg:shadow-none lg:ring-0"
                :class="ready ? 'translate-y-0 scale-100 opacity-100' : 'translate-y-6 scale-[0.98] opacity-0'"
            >
                <!-- Header (mobile/tablet only) -->
                <div class="relative overflow-hidden bg-gradient-to-br from-[#1a2980] to-[#26d0ce] px-6 pt-8 pb-7 text-center text-white lg:hidden">
                    <div class="pointer-events-none absolute -top-10 -right-10 h-32 w-32 rounded-full bg-white/10"></div>
                    <div class="pointer-events-none absolute -bottom-12 -left-8 h-28 w-28 rounded-full bg-white/10"></div>

                    <div class="relative mx-auto mb-4 h-28 w-28 overflow-hidden rounded-full bg-white shadow-lg ring-4 ring-white/30 sm:h-32 sm:w-32">
                        <img
                            src="/images/muhoko-logo.jpg"
                            alt="Muhoko Dairy Farm logo"
                            class="h-full w-full scale-[1.3] object-contain"
                        />
                    </div>
                    
                </div>

                <!-- Body -->
                <div class="px-6 pt-7 pb-6 sm:px-8 lg:p-0">
                    <!-- Desktop heading -->
                    <div class="mb-8 hidden lg:block">
                        <h2 class="text-3xl font-bold text-slate-900">Welcome back</h2>
                        <p class="mt-2 text-sm text-slate-500">Sign in to continue to your dashboard.</p>
                    </div>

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
                                    class="h-11 rounded-xl border-slate-200 bg-slate-50 pl-10 text-base transition focus-visible:border-blue-600 focus-visible:bg-white focus-visible:ring-4 focus-visible:ring-blue-500/20 sm:text-sm lg:h-12 lg:bg-white"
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
                                    class="h-11 rounded-xl border-slate-200 bg-slate-50 pr-11 pl-10 text-base transition focus-visible:border-blue-600 focus-visible:bg-white focus-visible:ring-4 focus-visible:ring-blue-500/20 sm:text-sm lg:h-12 lg:bg-white"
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
                            class="group relative mt-1 flex h-12 w-full items-center justify-center gap-2 overflow-hidden rounded-xl bg-gradient-to-r from-[#1a2980] to-[#26d0ce] text-sm font-bold tracking-widest text-white uppercase shadow-lg shadow-blue-900/30 transition hover:-translate-y-0.5 hover:shadow-xl focus-visible:ring-4 focus-visible:ring-blue-500/40 focus-visible:outline-none active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-70 motion-reduce:transition-none"
                        >
                            <!-- Shine sweep on hover -->
                            <span
                                class="pointer-events-none absolute inset-y-0 left-0 w-1/3 -translate-x-full -skew-x-12 bg-white/25 transition-transform duration-700 ease-out group-hover:translate-x-[450%] motion-reduce:hidden"
                            ></span>
                            <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" />
                            {{ form.processing ? 'Signing in...' : 'Sign in' }}
                        </button>
                    </form>

                    <!-- Footer (mobile/tablet only; desktop shows it in the brand panel) -->
                    <p class="mt-6 text-center text-xs text-slate-400 lg:hidden">
                        © {{ new Date().getFullYear() }} MUHOKO DAIRY. All rights reserved.
                    </p>
                </div>
            </div>
        </main>
    </div>
</template>