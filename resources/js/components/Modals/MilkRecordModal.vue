<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import SearchableSelect from './SearchableSelect.vue';

interface Animal {
    id: number;
    tag: string;
    name: string | null;
}

const props = defineProps<{ show: boolean; animals: Animal[]; today: string }>();
const emit = defineEmits<{ close: [] }>();
const options = computed(() =>
    props.animals.map((animal) => ({ id: animal.id, label: animal.name ? `${animal.tag} — ${animal.name}` : animal.tag })),
);
const form = useForm({ type: 'production', animal_id: null as number | null, record_date: props.today, litres: '', notes: '' });

watch(
    () => props.show,
    (show) => {
        if (!show) return;
        form.defaults({ type: 'production', animal_id: null, record_date: props.today, litres: '', notes: '' });
        form.reset();
        form.clearErrors();
    },
);

function submit(): void {
    form.post(route('milk-records.store'), {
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
        title="Add Milk Production Record"
        header-class="bg-green-600 text-white"
        :dirty="form.isDirty"
        mobile-centered
        @close="emit('close')"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Cow</label>
                <!--
                    One border only: the outer wrapper keeps it.
                    The [&_input]/[&_button] rules strip the border, ring, shadow and
                    padding from whatever SearchableSelect renders inside.
                -->
                <SearchableSelect
                    v-model="form.animal_id"
                    :options="options"
                    placeholder="Search lactating cows..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/25 [&_button]:border-0 [&_button]:shadow-none [&_button]:ring-0 [&_input]:border-0 [&_input]:bg-transparent [&_input]:p-0 [&_input]:shadow-none [&_input]:ring-0 [&_input]:outline-none [&_input]:focus:ring-0 [&_input]:focus:outline-none"
                />
                <p v-if="form.errors.animal_id" class="mt-1 text-sm text-red-600">{{ form.errors.animal_id }}</p>
                <p v-if="animals.length === 0" class="mt-1 text-sm text-amber-700">No lactating cows are available.</p>
            </div>
            <div>
                <label for="production-date" class="mb-1 block text-sm font-medium text-slate-700">Date</label>
                <input
                    id="production-date"
                    v-model="form.record_date"
                    data-autofocus
                    type="date"
                    required
                    :max="today"
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25 focus:outline-none"
                />
                <p v-if="form.errors.record_date" class="mt-1 text-sm text-red-600">{{ form.errors.record_date }}</p>
            </div>
            <div>
                <label for="production-litres" class="mb-1 block text-sm font-medium text-slate-700">Milk Amount (L)</label>
                <input
                    id="production-litres"
                    v-model="form.litres"
                    type="number"
                    min="0.01"
                    max="999.99"
                    step="0.01"
                    required
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25 focus:outline-none"
                />
                <p v-if="form.errors.litres" class="mt-1 text-sm text-red-600">{{ form.errors.litres }}</p>
            </div>
            <div>
                <label for="production-notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                <textarea
                    id="production-notes"
                    v-model="form.notes"
                    rows="3"
                    placeholder="Any additional notes about milk production..."
                    class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25 focus:outline-none"
                ></textarea>
                <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600">{{ form.errors.notes }}</p>
            </div>
        </form>
        <template #footer="{ requestClose }">
            <div class="flex items-center justify-end gap-2">
                <button
                    type="button"
                    class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-medium text-slate-800 hover:bg-slate-300"
                    @click="requestClose"
                >
                    Cancel
                </button>
                <button
                    type="button"
                    :disabled="form.processing || animals.length === 0 || !form.animal_id"
                    class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:opacity-60"
                    @click="submit"
                >
                    <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                    {{ form.processing ? 'Saving...' : 'Save' }}
                </button>
            </div>
        </template>
    </BaseModal>
</template>