<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { watch } from 'vue';
import BaseModal from './BaseModal.vue';

const props = defineProps<{ show: boolean; today: string }>();
const emit = defineEmits<{ close: [] }>();
const form = useForm({ sold_date: props.today, litres: '', notes: '' });

watch(
    () => props.show,
    (show) => {
        if (!show) return;
        form.defaults({ sold_date: props.today, litres: '', notes: '' });
        form.reset();
        form.clearErrors();
    },
);

function submit(): void {
    form.post(route('milk-sales.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    });
}
</script>

<template>
    <BaseModal
        :show="show"
        title="Add Daily Milk Sold Record"
        header-class="bg-cyan-500 text-slate-900"
        :dirty="form.isDirty"
        mobile-centered
        @close="emit('close')"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="sold-date" class="mb-1 block text-sm font-medium text-slate-700">Date</label>
                <input
                    id="sold-date"
                    v-model="form.sold_date"
                    data-autofocus
                    type="date"
                    required
                    :max="today"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p v-if="form.errors.sold_date" class="mt-1 text-sm text-red-600">{{ form.errors.sold_date }}</p>
            </div>
            <div>
                <label for="sold-litres" class="mb-1 block text-sm font-medium text-slate-700">Total Milk Sold (L)</label>
                <input
                    id="sold-litres"
                    v-model="form.litres"
                    type="number"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p v-if="form.errors.litres" class="mt-1 text-sm text-red-600">{{ form.errors.litres }}</p>
            </div>
            <div>
                <label for="sold-notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                <textarea id="sold-notes" v-model="form.notes" rows="3" class="w-full rounded-lg border-slate-300 text-sm"></textarea>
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
                {{ form.processing ? 'Saving...' : 'Save' }}
            </button>
        </template>
    </BaseModal>
</template>
