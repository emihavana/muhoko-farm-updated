<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { Head, Link, useForm } from '@inertiajs/vue3';

interface AnimalFormData {
    id: number;
    tag: string;
    name: string | null;
    breed: string | null;
    dob: string | null;
    status: string;
    expected_calving_date: string | null;
    dam_id: number | null;
    sire_id: number | null;
}

interface ParentOption {
    id: number;
    tag: string;
    name: string | null;
}

interface SireOption {
    id: number;
    name: string;
    bull_code: string | null;
}

const props = defineProps<{
    animal: AnimalFormData | null;
    statuses: string[];
    parentOptions: {
        dams: ParentOption[];
        sires: SireOption[];
    };
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Herd', href: '/animals' },
    { title: props.animal ? 'Edit animal' : 'Add animal', href: props.animal ? `/animals/${props.animal.id}/edit` : '/animals/create' },
];

const form = useForm({
    tag: props.animal?.tag ?? '',
    name: props.animal?.name ?? '',
    breed: props.animal?.breed ?? '',
    dob: props.animal?.dob ?? '',
    status: props.animal?.status ?? 'Heifer',
    expected_calving_date: props.animal?.expected_calving_date ?? '',
    dam_id: props.animal?.dam_id ?? null,
    sire_id: props.animal?.sire_id ?? null,
});

function submit(): void {
    if (props.animal) {
        form.put(route('animals.update', props.animal.id));
    } else {
        form.post(route('animals.store'));
    }
}
</script>

<template>
    <Head :title="animal ? 'Edit animal' : 'Add new cow'" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <main class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 lg:px-8">
            <header class="mb-6">
                <p class="text-sm font-semibold uppercase tracking-[0.16em] text-farm-primary">Herd management</p>
                <h1 class="mt-1 text-3xl font-semibold tracking-tight text-farm-primary">{{ animal ? 'Edit animal' : 'Add new cow' }}</h1>
                <p class="mt-1 text-sm text-slate-500">Enter the animal details below.</p>
            </header>

            <form class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" @submit.prevent="submit">
                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="space-y-1.5">
                        <label for="tag" class="text-sm font-medium text-slate-700">Tag number <span class="text-rose-600">*</span></label>
                        <input
                            id="tag"
                            v-model="form.tag"
                            required
                            maxlength="50"
                            class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <p v-if="form.errors.tag" class="text-sm text-rose-600">{{ form.errors.tag }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="name" class="text-sm font-medium text-slate-700">Name</label>
                        <input
                            id="name"
                            v-model="form.name"
                            maxlength="100"
                            class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <p v-if="form.errors.name" class="text-sm text-rose-600">{{ form.errors.name }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="breed" class="text-sm font-medium text-slate-700">Breed</label>
                        <input
                            id="breed"
                            v-model="form.breed"
                            maxlength="50"
                            class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <p v-if="form.errors.breed" class="text-sm text-rose-600">{{ form.errors.breed }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="dob" class="text-sm font-medium text-slate-700">Date of birth</label>
                        <input
                            id="dob"
                            v-model="form.dob"
                            type="date"
                            class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <p v-if="form.errors.dob" class="text-sm text-rose-600">{{ form.errors.dob }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="status" class="text-sm font-medium text-slate-700">Status <span class="text-rose-600">*</span></label>
                        <select
                            id="status"
                            v-model="form.status"
                            required
                            class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        >
                            <option v-for="status in statuses" :key="status" :value="status">{{ status }}</option>
                        </select>
                        <p v-if="form.errors.status" class="text-sm text-rose-600">{{ form.errors.status }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="expected_calving_date" class="text-sm font-medium text-slate-700">Expected calving date</label>
                        <input
                            id="expected_calving_date"
                            v-model="form.expected_calving_date"
                            type="date"
                            class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        />
                        <p class="text-xs text-slate-500">Set this date to include the animal in the Pregnant tab.</p>
                        <p v-if="form.errors.expected_calving_date" class="text-sm text-rose-600">{{ form.errors.expected_calving_date }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="dam_id" class="text-sm font-medium text-slate-700">Dam (Mother)</label>
                        <select
                            id="dam_id"
                            v-model="form.dam_id"
                            class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        >
                            <option :value="null">— Select Dam —</option>
                            <option v-for="dam in parentOptions.dams" :key="dam.id" :value="dam.id">
                                {{ dam.name ? `${dam.name} (${dam.tag})` : dam.tag }}
                            </option>
                        </select>
                        <p v-if="form.errors.dam_id" class="text-sm text-rose-600">{{ form.errors.dam_id }}</p>
                    </div>
                    <div class="space-y-1.5">
                        <label for="sire_id" class="text-sm font-medium text-slate-700">Sire (Father)</label>
                        <select
                            id="sire_id"
                            v-model="form.sire_id"
                            class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-farm-primary focus:ring-farm-primary"
                        >
                            <option :value="null">— Select Sire —</option>
                            <option v-for="sire in parentOptions.sires" :key="sire.id" :value="sire.id">
                                {{ sire.name }}{{ sire.bull_code ? ` (${sire.bull_code})` : '' }}
                            </option>
                        </select>
                        <p v-if="form.errors.sire_id" class="text-sm text-rose-600">{{ form.errors.sire_id }}</p>
                    </div>
                </div>

                <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                    <Link
                        :href="route('animals.index')"
                        class="rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-medium text-slate-700 hover:bg-slate-50"
                    >
                        Cancel
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        :class="[
                            'rounded-xl px-5 py-2.5 text-sm font-semibold shadow-sm disabled:cursor-not-allowed disabled:opacity-60',
                            animal ? 'bg-farm-warning text-farm-dark hover:brightness-95' : 'bg-farm-success text-white hover:brightness-90',
                        ]"
                    >
                        {{ form.processing ? 'Saving...' : animal ? 'Save changes' : 'Add cow' }}
                    </button>
                </div>
            </form>
        </main>
    </AppLayout>
</template>
