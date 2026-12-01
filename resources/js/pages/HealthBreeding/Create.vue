<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface AnimalOption {
    id: number;
    tag: string;
    name: string | null;
}

const props = defineProps<{
    today: string;
    animals: AnimalOption[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Health & Breeding', href: '/health-breeding' },
    { title: 'Add record', href: '/health-breeding/create' },
];

const form = useForm({
    visit_date: props.today,
    vet_name: '',
    reason: '',
    animal_id: '',
    notes: '',
});

function submit(): void {
    form.post(route('health-breeding.store'));
}
</script>

<template>
    <Head title="Add Health & Breeding Record" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="mx-auto w-full max-w-2xl px-4 py-8 sm:px-6 lg:px-8">
            <header class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-farm-primary">Herd management</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight text-farm-primary">Add Health &amp; Breeding Record</h1>
                <p class="mt-1 text-sm text-slate-500">Record a veterinary visit or breeding event for an animal.</p>
            </header>

            <form class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="submit">
                <div class="space-y-1.5">
                    <label for="visit_date" class="text-sm font-medium text-slate-700">Visit date <span class="text-rose-600">*</span></label>
                    <input
                        id="visit_date"
                        v-model="form.visit_date"
                        type="date"
                        required
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                    />
                    <p v-if="form.errors.visit_date" class="text-sm text-rose-600">{{ form.errors.visit_date }}</p>
                </div>

                <div class="space-y-1.5">
                    <label for="vet_name" class="text-sm font-medium text-slate-700">Vet <span class="text-rose-600">*</span></label>
                    <input
                        id="vet_name"
                        v-model="form.vet_name"
                        type="text"
                        maxlength="255"
                        required
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                    />
                    <p v-if="form.errors.vet_name" class="text-sm text-rose-600">{{ form.errors.vet_name }}</p>
                </div>

                <div class="space-y-1.5">
                    <label for="reason" class="text-sm font-medium text-slate-700">Reason <span class="text-rose-600">*</span></label>
                    <input
                        id="reason"
                        v-model="form.reason"
                        type="text"
                        maxlength="255"
                        required
                        placeholder="e.g. Insemination, calving, sickness"
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                    />
                    <p v-if="form.errors.reason" class="text-sm text-rose-600">{{ form.errors.reason }}</p>
                </div>

                <div class="space-y-1.5">
                    <label for="animal_id" class="text-sm font-medium text-slate-700">Cow <span class="text-rose-600">*</span></label>
                    <select
                        id="animal_id"
                        v-model="form.animal_id"
                        required
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                    >
                        <option value="" disabled>Select an animal</option>
                        <option v-for="animal in animals" :key="animal.id" :value="animal.id">
                            {{ animal.tag }}{{ animal.name ? ` — ${animal.name}` : '' }}
                        </option>
                    </select>
                    <p v-if="animals.length === 0" class="text-sm text-amber-700">Add an animal to the herd before recording a visit.</p>
                    <p v-if="form.errors.animal_id" class="text-sm text-rose-600">{{ form.errors.animal_id }}</p>
                </div>

                <div class="space-y-1.5">
                    <label for="notes" class="text-sm font-medium text-slate-700">Notes</label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="4"
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                    ></textarea>
                    <p v-if="form.errors.notes" class="text-sm text-rose-600">{{ form.errors.notes }}</p>
                </div>

                <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                    <Link
                        :href="route('health-breeding.index')"
                        class="rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing || animals.length === 0"
                        class="rounded-xl bg-farm-success px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:brightness-90 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? 'Saving...' : 'Save record' }}
                    </button>
                </div>
            </form>
        </main>
    </AppLayout>
</template>
