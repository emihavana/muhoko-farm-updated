<script setup lang="ts">
import { TransitionRoot } from '@headlessui/vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';

import DeleteUser from '@/components/DeleteUser.vue';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/AppLayout.vue';
import SettingsLayout from '@/layouts/settings/Layout.vue';
import { type BreadcrumbItem, type SharedData, type User } from '@/types';

interface Props {
    mustVerifyEmail: boolean;
    status?: string;
    className?: string;
}

defineProps<Props>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Profile settings',
        href: '/settings/profile',
    },
];

const page = usePage<SharedData>();
const user = page.props.auth.user as User;

// Same bordered field look as the modals
const field =
    'h-10 w-full rounded-lg border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus-visible:border-blue-500 focus-visible:ring-2 focus-visible:ring-blue-500/25 focus-visible:outline-none';

const form = useForm({
    name: user.name,
    email: user.email,
});

const submit = () => {
    form.patch(route('profile.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Profile settings" />

        <SettingsLayout>
            <div class="space-y-6">
                <!-- Profile card -->
                <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
                    <header class="bg-farm-primary px-5 py-3 text-white">
                        <h2 class="font-semibold">Profile information</h2>
                        <p class="text-sm text-white/85">Update your name and email address</p>
                    </header>

                    <form @submit.prevent="submit" class="space-y-5 p-5">
                        <div class="grid gap-1.5">
                            <Label for="name" class="text-sm font-medium text-slate-700">Name</Label>
                            <Input id="name" v-model="form.name" required autocomplete="name" placeholder="Full name" :class="field" />
                            <InputError :message="form.errors.name" />
                        </div>

                        <div class="grid gap-1.5">
                            <Label for="email" class="text-sm font-medium text-slate-700">Email address</Label>
                            <Input
                                id="email"
                                type="email"
                                v-model="form.email"
                                required
                                autocomplete="username"
                                placeholder="Email address"
                                :class="field"
                            />
                            <InputError :message="form.errors.email" />
                        </div>

                        <div v-if="mustVerifyEmail && !user.email_verified_at" class="rounded-lg bg-amber-50 px-3 py-2 ring-1 ring-amber-200">
                            <p class="text-sm text-slate-800">
                                Your email address is unverified.
                                <Link
                                    :href="route('verification.send')"
                                    method="post"
                                    as="button"
                                    class="rounded-md text-sm font-medium text-blue-700 underline hover:text-blue-900 focus:ring-2 focus:ring-blue-500/40 focus:outline-none"
                                >
                                    Click here to re-send the verification email.
                                </Link>
                            </p>

                            <div v-if="status === 'verification-link-sent'" class="mt-2 text-sm font-medium text-green-700">
                                A new verification link has been sent to your email address.
                            </div>
                        </div>

                        <div class="flex items-center gap-4 border-t border-slate-200 pt-4">
                            <button
                                type="submit"
                                :disabled="form.processing"
                                class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:opacity-60"
                            >
                                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                                {{ form.processing ? 'Saving...' : 'Save' }}
                            </button>

                            <TransitionRoot
                                :show="form.recentlySuccessful"
                                enter="transition ease-in-out"
                                enter-from="opacity-0"
                                leave="transition ease-in-out"
                                leave-to="opacity-0"
                            >
                                <p class="text-sm font-medium text-green-700">Saved.</p>
                            </TransitionRoot>
                        </div>
                    </form>
                </section>

                <DeleteUser />
            </div>
        </SettingsLayout>
    </AppLayout>
</template>