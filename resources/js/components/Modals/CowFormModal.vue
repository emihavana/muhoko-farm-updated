<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, watch } from 'vue';
import BaseModal from './BaseModal.vue';
import SearchableSelect from './SearchableSelect.vue';

interface Cow {
    id: number;
    tag: string;
    name: string | null;
    breed: string | null;
    dob: string | null;
    status: string;
    expected_calving_date: string | null;
    lactation_number: number;
    dam_id: number | null;
    sire_id: number | null;
}

interface Parent {
    id: number;
    name: string | null;
    tag: string;
}

interface Sire {
    id: number;
    name: string;
    bull_code: string | null;
}

const props = defineProps<{
    show: boolean;
    cow: Cow | null;
    statuses: string[];
    dams: Parent[];
    sires: Sire[];
}>();

const emit = defineEmits<{ close: [] }>();
const damOptions = computed(() => props.dams.map((dam) => ({ id: dam.id, label: dam.name ? `${dam.name} (${dam.tag})` : dam.tag })));
const sireOptions = computed(() =>
    props.sires.map((sire) => ({ id: sire.id, label: sire.bull_code ? `${sire.name} (${sire.bull_code})` : sire.name })),
);
const form = useForm({
    tag: '',
    name: '',
    breed: '',
    dob: '',
    status: 'Calf',
    expected_calving_date: '',
    lactation_number: 0,
    dam_id: null as number | null,
    sire_id: null as number | null,
});

watch(
    () => [props.show, props.cow] as const,
    ([show, cow]) => {
        if (!show) return;
        form.defaults({
            tag: cow?.tag ?? '',
            name: cow?.name ?? '',
            breed: cow?.breed ?? '',
            dob: cow?.dob ?? '',
            status: cow?.status ?? 'Calf',
            expected_calving_date: cow?.expected_calving_date ?? '',
            lactation_number: cow?.lactation_number ?? 0,
            dam_id: cow?.dam_id ?? null,
            sire_id: cow?.sire_id ?? null,
        });
        form.reset();
        form.clearErrors();
    },
    { immediate: true, deep: true },
);

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('close');
        },
    };

    if (props.cow) {
        form.put(route('animals.update', props.cow.id), options);
    } else {
        form.post(route('animals.store'), options);
    }
}
</script>

<template>
    <BaseModal
        :show="show"
        :title="cow ? 'Edit Cow' : 'Add New Cow'"
        header-class="bg-farm-primary text-white"
        max-width="max-w-2xl"
        :dirty="form.isDirty"
        @close="emit('close')"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="cow-tag" class="mb-1 block text-sm font-medium text-slate-700">Tag</label>
                    <input
                        id="cow-tag"
                        v-model="form.tag"
                        data-autofocus
                        required
                        maxlength="50"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <p v-if="form.errors.tag" class="mt-1 text-sm text-red-600">{{ form.errors.tag }}</p>
                </div>
                <div>
                    <label for="cow-name" class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                    <input
                        id="cow-name"
                        v-model="form.name"
                        required
                        maxlength="100"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
                </div>
                <div>
                    <label for="cow-breed" class="mb-1 block text-sm font-medium text-slate-700">Breed</label>
                    <input
                        id="cow-breed"
                        v-model="form.breed"
                        required
                        maxlength="50"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <p v-if="form.errors.breed" class="mt-1 text-sm text-red-600">{{ form.errors.breed }}</p>
                </div>
                <div>
                    <label for="cow-dob" class="mb-1 block text-sm font-medium text-slate-700">Date of Birth</label>
                    <input
                        id="cow-dob"
                        v-model="form.dob"
                        type="date"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <p v-if="form.errors.dob" class="mt-1 text-sm text-red-600">{{ form.errors.dob }}</p>
                </div>
                <div>
                    <label for="cow-status" class="mb-1 block text-sm font-medium text-slate-700">Status</label>
                    <select
                        id="cow-status"
                        v-model="form.status"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    >
                        <option v-for="status in statuses" :key="status" :value="status">{{ status }}</option>
                    </select>
                    <p v-if="form.errors.status" class="mt-1 text-sm text-red-600">{{ form.errors.status }}</p>
                </div>
                <div>
                    <label for="cow-lactation" class="mb-1 block text-sm font-medium text-slate-700">Lactation Number</label>
                    <input
                        id="cow-lactation"
                        v-model.number="form.lactation_number"
                        type="number"
                        min="0"
                        required
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <p v-if="form.errors.lactation_number" class="mt-1 text-sm text-red-600">{{ form.errors.lactation_number }}</p>
                </div>
                <div v-if="form.status === 'Pregnant'" class="sm:col-span-2">
                    <label for="cow-calving-date" class="mb-1 block text-sm font-medium text-slate-700">Expected Calving Date</label>
                    <input
                        id="cow-calving-date"
                        v-model="form.expected_calving_date"
                        type="date"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                    />
                    <p v-if="form.errors.expected_calving_date" class="mt-1 text-sm text-red-600">{{ form.errors.expected_calving_date }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Dam (Mother)</label>
                    <SearchableSelect
                        v-model="form.dam_id"
                        :options="damOptions"
                        placeholder="Search dams..."
                        empty-label="No dam selected"
                    />
                    <p v-if="form.errors.dam_id" class="mt-1 text-sm text-red-600">{{ form.errors.dam_id }}</p>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700">Sire (Father)</label>
                    <SearchableSelect
                        v-model="form.sire_id"
                        :options="sireOptions"
                        placeholder="Search sires..."
                        empty-label="No sire selected"
                    />
                    <p v-if="form.errors.sire_id" class="mt-1 text-sm text-red-600">{{ form.errors.sire_id }}</p>
                </div>
            </div>
        </form>
        <template #footer="{ requestClose }">
            <button type="button" class="rounded-lg bg-slate-200 px-4 py-2 text-sm text-slate-800 hover:bg-slate-300" @click="requestClose">
                Cancel
            </button>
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
