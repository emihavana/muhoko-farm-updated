<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

interface AnimalOption {
    id: number;
    tag: string;
    name: string | null;
}

const props = defineProps<{
    type: 'production' | 'sales';
    today: string;
    animals: AnimalOption[];
}>();

const pageTitle = props.type === 'production' ? 'Add production record' : 'Record milk sale';
const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Milk Records', href: '/milk-records' },
    { title: props.type === 'production' ? 'Production' : 'Sales', href: `/milk-records?type=${props.type}` },
    { title: pageTitle, href: `/milk-records/create?type=${props.type}` },
];

const form = useForm({
    type: props.type,
    animal_id: '',
    record_date: props.today,
    sold_date: props.today,
    litres: '',
    notes: '',
});

const recordDate = computed({
    get: () => (props.type === 'production' ? form.record_date : form.sold_date),
    set: (value: string) => {
        if (props.type === 'production') {
            form.record_date = value;
        } else {
            form.sold_date = value;
        }
    },
});

function submit(): void {
    form.post(route('milk-records.store'));
}
</script>

<template>
    <Head :title="pageTitle" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="mx-auto w-full max-w-2xl px-4 py-8 sm:px-6 lg:px-8">
            <header class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-farm-primary">Milk management</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight text-farm-primary">{{ pageTitle }}</h1>
                <p class="mt-1 text-sm text-slate-500">
                    {{ type === 'production' ? 'Record milk collected from a lactating cow.' : 'Record the total milk sold on a date.' }}
                </p>
            </header>

            <form class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="submit">
                <div v-if="type === 'production'" class="space-y-1.5">
                    <label for="animal_id" class="text-sm font-medium text-slate-700">Cow <span class="text-rose-600">*</span></label>
                    <select
                        id="animal_id"
                        v-model="form.animal_id"
                        required
                        :disabled="animals.length === 0"
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary disabled:bg-slate-100"
                    >
                        <option value="" disabled>Select a cow</option>
                        <option v-for="animal in animals" :key="animal.id" :value="animal.id">
                            {{ animal.tag }}{{ animal.name ? ` — ${animal.name}` : '' }}
                        </option>
                    </select>
                    <p v-if="animals.length === 0" class="text-sm text-amber-700">No active lactating cows are available.</p>
                    <p v-if="form.errors.animal_id" class="text-sm text-rose-600">{{ form.errors.animal_id }}</p>
                </div>

                <div class="space-y-1.5">
                    <label :for="type === 'production' ? 'record_date' : 'sold_date'" class="text-sm font-medium text-slate-700">
                        Date <span class="text-rose-600">*</span>
                    </label>
                    <input
                        :id="type === 'production' ? 'record_date' : 'sold_date'"
                        v-model="recordDate"
                        type="date"
                        required
                        :max="today"
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                    />
                    <p v-if="type === 'production' && form.errors.record_date" class="text-sm text-rose-600">{{ form.errors.record_date }}</p>
                    <p v-if="type === 'sales' && form.errors.sold_date" class="text-sm text-rose-600">{{ form.errors.sold_date }}</p>
                </div>

                <div class="space-y-1.5">
                    <label for="litres" class="text-sm font-medium text-slate-700">Amount (litres) <span class="text-rose-600">*</span></label>
                    <input
                        id="litres"
                        v-model="form.litres"
                        type="number"
                        min="0.01"
                        :max="type === 'production' ? 999.99 : 99999999.99"
                        step="0.01"
                        required
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                    />
                    <p v-if="form.errors.litres" class="text-sm text-rose-600">{{ form.errors.litres }}</p>
                </div>

                <div class="space-y-1.5">
                    <label for="notes" class="text-sm font-medium text-slate-700">Notes</label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        rows="3"
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                    ></textarea>
                    <p v-if="form.errors.notes" class="text-sm text-rose-600">{{ form.errors.notes }}</p>
                </div>

                <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                    <Link
                        :href="route('milk-records.index', { type })"
                        class="rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing || (type === 'production' && animals.length === 0)"
                        class="rounded-xl bg-farm-success px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:brightness-90 disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {{ form.processing ? 'Saving...' : type === 'production' ? 'Save production record' : 'Save sale' }}
                    </button>
                </div>
            </form>
        </main>
    </AppLayout>
</template>
