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
const animalOptions = computed(() => props.animals.map((animal) => ({ id: animal.id, label: animal.name ? `${animal.tag} — ${animal.name}` : animal.tag })));
const form = useForm({
    visit_date: props.today,
    vet_name: '',
    reason: 'Checkup',
    animal_id: null as number | null,
    notes: '',
});

watch(
    () => props.show,
    (show) => {
        if (!show) return;
        form.defaults({ visit_date: props.today, vet_name: '', reason: 'Checkup', animal_id: null, notes: '' });
        form.reset();
        form.clearErrors();
    },
);

function submit(): void {
    form.post(route('health-records.store'), {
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
        title="Add Health & Breeding Record"
        header-class="bg-amber-500 text-slate-900"
        :dirty="form.isDirty"
        @close="emit('close')"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="health-visit-date" class="mb-1 block text-sm font-medium text-slate-700">Visit Date</label>
                <input
                    id="health-visit-date"
                    v-model="form.visit_date"
                    data-autofocus
                    type="date"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p v-if="form.errors.visit_date" class="mt-1 text-sm text-red-600">{{ form.errors.visit_date }}</p>
            </div>
            <div>
                <label for="health-vet" class="mb-1 block text-sm font-medium text-slate-700">Veterinarian</label>
                <input
                    id="health-vet"
                    v-model="form.vet_name"
                    required
                    maxlength="255"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p v-if="form.errors.vet_name" class="mt-1 text-sm text-red-600">{{ form.errors.vet_name }}</p>
            </div>
            <div>
                <label for="health-reason" class="mb-1 block text-sm font-medium text-slate-700">Reason</label>
                <select
                    id="health-reason"
                    v-model="form.reason"
                    required
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                >
                    <option>Vaccination</option>
                    <option>Sickness</option>
                    <option>Checkup</option>
                    <option>Breeding</option>
                    <option>Other</option>
                </select>
                <p v-if="form.errors.reason" class="mt-1 text-sm text-red-600">{{ form.errors.reason }}</p>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700">Cow (optional)</label>
                <SearchableSelect
                    v-model="form.animal_id"
                    :options="animalOptions"
                    placeholder="Search cows..."
                    empty-label="General Visit"
                />
                <p v-if="form.errors.animal_id" class="mt-1 text-sm text-red-600">{{ form.errors.animal_id }}</p>
            </div>
            <div>
                <label for="health-notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                <textarea id="health-notes" v-model="form.notes" rows="3" class="w-full rounded-lg border-slate-300 text-sm"></textarea>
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
