<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface Sire {
    id: number;
    name: string | null;
    breed: string | null;
    bull_code: string | null;
    notes: string | null;
}

const props = defineProps<{ sire: Sire | null }>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Sires', href: '/sires' },
    { title: props.sire ? 'Edit sire' : 'Add sire', href: props.sire ? `/sires/${props.sire.id}/edit` : '/sires/create' },
];

const form = useForm({
    name: props.sire?.name ?? '',
    breed: props.sire?.breed ?? '',
    bull_code: props.sire?.bull_code ?? '',
    notes: props.sire?.notes ?? '',
});

function submit(): void {
    if (props.sire) {
        form.put(route('sires.update', props.sire.id));
    } else {
        form.post(route('sires.store'));
    }
}
</script>

<template>
    <Head :title="sire ? 'Edit sire' : 'Add new sire'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="w-full space-y-4 px-4 py-4 sm:px-6 lg:px-8">
            <header class="rounded-lg bg-farm-primary px-4 py-3 text-white shadow-sm">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-white">Sires Management</p>
                <h1 class="mt-1 text-2xl font-semibold">{{ sire ? 'Edit sire' : 'Add new sire' }}</h1>
            </header>

            <form class="space-y-5 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm sm:p-6" @submit.prevent="submit">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="sire-name" class="text-sm font-medium text-slate-700">Name *</label>
                        <input
                            id="sire-name"
                            v-model="form.name"
                            required
                            maxlength="100"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <p v-if="form.errors.name" class="text-sm text-farm-danger">{{ form.errors.name }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="sire-breed" class="text-sm font-medium text-slate-700">Breed</label>
                        <input
                            id="sire-breed"
                            v-model="form.breed"
                            maxlength="50"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <p v-if="form.errors.breed" class="text-sm text-farm-danger">{{ form.errors.breed }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="bull-code" class="text-sm font-medium text-slate-700">Bull Code</label>
                        <input
                            id="bull-code"
                            v-model="form.bull_code"
                            maxlength="50"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <p class="text-xs text-slate-500">This code is also used as the sire's unique herd tag.</p>
                        <p v-if="form.errors.bull_code" class="text-sm text-farm-danger">{{ form.errors.bull_code }}</p>
                    </div>
                    <div class="space-y-1.5 sm:col-span-2">
                        <label for="sire-notes" class="text-sm font-medium text-slate-700">Notes</label>
                        <textarea
                            id="sire-notes"
                            v-model="form.notes"
                            rows="4"
                            maxlength="5000"
                            class="w-full rounded-lg border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        ></textarea>
                        <p v-if="form.errors.notes" class="text-sm text-farm-danger">{{ form.errors.notes }}</p>
                    </div>
                </div>

                <footer class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
                    <Link
                        :href="route('sires.index')"
                        class="rounded-lg border border-slate-300 px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-lg bg-farm-success px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:brightness-90 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? 'Saving...' : sire ? 'Save changes' : 'Add Sire' }}
                    </button>
                </footer>
            </form>
        </main>
    </AppLayout>
</template>
