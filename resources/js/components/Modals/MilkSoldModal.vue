<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle, Plus } from 'lucide-vue-next';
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
        header-class="bg-[#18a2b8] text-white"
        :dirty="form.isDirty"
        mobile-centered
        @close="emit('close')"
    >
        <template #title>
            <span class="inline-flex items-center gap-1.5 font-semibold">
                <Plus class="h-4 w-4" aria-hidden="true" />
                Add Daily Milk Sold
            </span>
        </template>

        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="sold-date" class="mb-1 block text-xs font-medium text-slate-700">
                    Sold Date <span class="text-red-600">*</span>
                </label>
                <input
                    id="sold-date"
                    v-model="form.sold_date"
                    data-autofocus
                    type="date"
                    required
                    :max="today"
                    class="w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#18a2b8] focus:ring-2 focus:ring-[#18a2b8]/25 focus:outline-none"
                />
                <p v-if="form.errors.sold_date" class="mt-1 text-xs text-red-600">{{ form.errors.sold_date }}</p>
            </div>

            <div>
                <label for="sold-litres" class="mb-1 block text-xs font-medium text-slate-700">
                    Total Milk Sold (Liters) <span class="text-red-600">*</span>
                </label>
                <input
                    id="sold-litres"
                    v-model="form.litres"
                    type="number"
                    min="0.01"
                    max="99999999.99"
                    step="0.01"
                    required
                    class="w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-[#18a2b8] focus:ring-2 focus:ring-[#18a2b8]/25 focus:outline-none"
                />
                <p v-if="form.errors.litres" class="mt-1 text-xs text-red-600">{{ form.errors.litres }}</p>
            </div>

            <div>
                <label for="sold-notes" class="mb-1 block text-xs font-medium text-slate-700">Notes</label>
                <textarea
                    id="sold-notes"
                    v-model="form.notes"
                    rows="3"
                    placeholder="Any additional notes about milk sold.."
                    class="w-full rounded border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#18a2b8] focus:ring-2 focus:ring-[#18a2b8]/25 focus:outline-none"
                ></textarea>
                <p v-if="form.errors.notes" class="mt-1 text-xs text-red-600">{{ form.errors.notes }}</p>
            </div>
        </form>

        <template #footer="{ requestClose }">
            <div class="flex items-center justify-end gap-2">
                <button
                    type="button"
                    class="rounded bg-[#6c757d] px-3.5 py-1.5 text-sm font-medium text-white hover:bg-[#5c636a]"
                    @click="requestClose"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="form.processing"
                    class="inline-flex items-center gap-1.5 rounded bg-[#28a745] px-3.5 py-1.5 text-sm font-medium text-white hover:bg-[#218838] disabled:opacity-60"
                    @click="submit"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    {{ form.processing ? 'Saving...' : 'Save Milk Sold' }}
                </button>
            </div>
        </template>
    </BaseModal>
</template>