<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { watch } from 'vue';
import BaseModal from './BaseModal.vue';

interface Cow {
    id: number;
    tag: string;
    name: string | null;
    lactationNumber: number;
}

const props = defineProps<{ show: boolean; cow: Cow; today: string }>();
const emit = defineEmits<{ close: [] }>();
const form = useForm({ start_date: props.today, notes: '' });

watch(
    () => props.show,
    (show) => {
        if (!show) return;
        form.defaults({ start_date: props.today, notes: '' });
        form.reset();
        form.clearErrors();
    },
);

function submit(): void {
    form.post(route('animals.lactations.start', props.cow.id), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    });
}
</script>

<template>
    <BaseModal :show="show" title="Start New Lactation" header-class="bg-green-600 text-white" :dirty="form.isDirty" @close="emit('close')">
        <form class="space-y-4" @submit.prevent="submit">
            <p class="text-sm text-slate-700">
                Confirm starting a new lactation for <span class="font-semibold">{{ cow.name || 'Cow' }} ({{ cow.tag }})</span>. This will increment
                the lactation number to #{{ cow.lactationNumber + 1 }} and set status to Lactating.
            </p>
            <div>
                <label for="lactation-start-date" class="mb-1 block text-sm font-medium text-slate-700">Start Date</label>
                <input
                    id="lactation-start-date"
                    v-model="form.start_date"
                    data-autofocus
                    type="date"
                    :max="today"
                    class="w-full rounded-lg border border-slate-400 px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/30 focus:outline-none"
                />
                <p v-if="form.errors.start_date" class="mt-1 text-sm text-red-600">{{ form.errors.start_date }}</p>
                <p v-if="form.errors.lactation" class="mt-1 text-sm text-red-600">{{ form.errors.lactation }}</p>
            </div>
            <div>
                <label for="lactation-start-notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                <textarea
                    id="lactation-start-notes"
                    v-model="form.notes"
                    rows="3"
                    placeholder="Optional notes..."
                    class="w-full rounded-lg border border-slate-400 px-3 py-2 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/30 focus:outline-none"
                ></textarea>
                <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600">{{ form.errors.notes }}</p>
            </div>
        </form>
        <template #footer="{ requestClose }">
            <button type="button" class="rounded-lg bg-slate-200 px-4 py-2 text-sm hover:bg-slate-300" @click="requestClose">Cancel</button>
            <button
                type="button"
                :disabled="form.processing"
                class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm text-white hover:bg-green-700 disabled:opacity-60"
                @click="submit"
            >
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                {{ form.processing ? 'Starting...' : 'Confirm Start' }}
            </button>
        </template>
    </BaseModal>
</template>