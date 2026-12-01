<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { watch } from 'vue';
import BaseModal from './BaseModal.vue';

interface Cow {
    id: number;
    tag: string;
    name: string | null;
}

interface Summary {
    number: number;
    totalProduction: number;
    daysRecorded: number;
    averageDailyProduction: number;
}

const props = defineProps<{ show: boolean; cow: Cow; summary: Summary; today: string }>();
const emit = defineEmits<{ close: [] }>();
const form = useForm({ end_date: props.today, notes: '' });

watch(
    () => props.show,
    (show) => {
        if (!show) return;
        form.defaults({ end_date: props.today, notes: '' });
        form.reset();
        form.clearErrors();
    },
);

function formatLitres(value: number): string {
    return new Intl.NumberFormat('en', { maximumFractionDigits: 1 }).format(value);
}

function submit(): void {
    form.post(route('animals.lactations.end', props.cow.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    });
}
</script>

<template>
    <BaseModal :show="show" title="End Current Lactation" header-class="bg-amber-500 text-slate-900" :dirty="form.isDirty" @close="emit('close')">
        <form class="space-y-4" @submit.prevent="submit">
            <dl class="grid grid-cols-2 gap-3 rounded-lg bg-slate-50 p-4 text-sm">
                <div>
                    <dt class="text-slate-500">Lactation</dt>
                    <dd class="font-semibold text-slate-900">#{{ summary.number }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Total production</dt>
                    <dd class="font-semibold text-slate-900">{{ formatLitres(summary.totalProduction) }} L</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Days recorded</dt>
                    <dd class="font-semibold text-slate-900">{{ summary.daysRecorded }}</dd>
                </div>
                <div>
                    <dt class="text-slate-500">Daily average</dt>
                    <dd class="font-semibold text-slate-900">{{ formatLitres(summary.averageDailyProduction) }} L</dd>
                </div>
            </dl>
            <p class="rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                Confirm ending the current lactation for {{ cow.name || 'Cow' }} ({{ cow.tag }}). This will close the lactation, save totals to
                history, and set the cow's status to Dry.
            </p>
            <div>
                <label for="lactation-end-date" class="mb-1 block text-sm font-medium text-slate-700">End Date</label>
                <input
                    id="lactation-end-date"
                    v-model="form.end_date"
                    data-autofocus
                    type="date"
                    required
                    :max="today"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p v-if="form.errors.end_date" class="mt-1 text-sm text-red-600">{{ form.errors.end_date }}</p>
                <p v-if="form.errors.lactation" class="mt-1 text-sm text-red-600">{{ form.errors.lactation }}</p>
            </div>
            <div>
                <label for="lactation-end-notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                <textarea id="lactation-end-notes" v-model="form.notes" rows="3" class="w-full rounded-lg border-slate-300 text-sm"></textarea>
                <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600">{{ form.errors.notes }}</p>
            </div>
        </form>
        <template #footer="{ requestClose }">
            <button type="button" class="rounded-lg bg-slate-200 px-4 py-2 text-sm hover:bg-slate-300" @click="requestClose">Cancel</button>
            <button
                type="button"
                :disabled="form.processing"
                class="inline-flex items-center gap-2 rounded-lg bg-amber-500 px-4 py-2 text-sm text-slate-900 hover:bg-amber-600 disabled:opacity-60"
                @click="submit"
            >
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                {{ form.processing ? 'Ending...' : 'Confirm End' }}
            </button>
        </template>
    </BaseModal>
</template>
