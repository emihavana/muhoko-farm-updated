<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import BaseModal from './BaseModal.vue';

type TransactionType = '' | 'Money In' | 'Sales' | 'Expense';

interface CategoryOption {
    id: number;
    name: string;
    type: Exclude<TransactionType, ''>;
}

interface TransactionForm {
    date: string;
    type: TransactionType;
    category_id: number | null;
    description: string;
    units: string;
    unit_cost: string;
    amount: string;
}

const props = defineProps<{
    show: boolean;
    today: string;
    categories: CategoryOption[];
}>();
const emit = defineEmits<{ close: [] }>();

// One shared style for every field: border WIDTH + colour (border-slate-300 alone sets colour only)
const field =
    'w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/25 focus:outline-none';

const lastDefaultUnits = ref('');
const form = useForm<TransactionForm>({
    date: props.today,
    type: '',
    category_id: null,
    description: '',
    units: '',
    unit_cost: '',
    amount: '',
});
const matchingCategories = computed(() => props.categories.filter((category) => category.type === form.type));

watch(
    () => props.show,
    (show) => {
        if (!show) return;
        form.defaults({
            date: props.today,
            type: '',
            category_id: null,
            description: '',
            units: '',
            unit_cost: '',
            amount: '',
        });
        form.reset();
        form.clearErrors();
        lastDefaultUnits.value = '';
    },
);

watch(
    () => form.type,
    (type) => {
        form.category_id = null;
        form.clearErrors('category_id');
        if (!type) return;

        const defaultUnits = type === 'Expense' ? '1' : '-1';
        if (!form.units || form.units === lastDefaultUnits.value) {
            form.units = defaultUnits;
        }
        lastDefaultUnits.value = defaultUnits;
    },
);

function submit(): void {
    form.post(route('transactions.store'), {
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
    title="New Transaction"
    header-class="bg-blue-700 text-white"
    :dirty="form.isDirty"
    mobile-centered
    @close="emit('close')"
>
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="transaction-date" class="mb-1 block text-sm font-medium text-slate-700">Date <span class="text-red-600">*</span></label>
                <input id="transaction-date" v-model="form.date" data-autofocus type="date" required :class="field" />
                <p v-if="form.errors.date" class="mt-1 text-sm text-red-600">{{ form.errors.date }}</p>
            </div>
            <div>
                <label for="transaction-type" class="mb-1 block text-sm font-medium text-slate-700">Type <span class="text-red-600">*</span></label>
                <select id="transaction-type" v-model="form.type" required :class="field">
                    <option value="">Select Type</option>
                    <option value="Money In">Money In</option>
                    <option value="Sales">Sales</option>
                    <option value="Expense">Expense</option>
                </select>
                <p v-if="form.errors.type" class="mt-1 text-sm text-red-600">{{ form.errors.type }}</p>
            </div>
            <div>
                <label for="transaction-category" class="mb-1 block text-sm font-medium text-slate-700">
                    Category <span class="text-red-600">*</span>
                </label>
                <select
                    id="transaction-category"
                    v-model="form.category_id"
                    required
                    :disabled="!form.type"
                    :class="[field, 'disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-500']"
                >
                    <option :value="null">{{ form.type ? 'Select Category' : 'Select a type first' }}</option>
                    <option v-for="category in matchingCategories" :key="category.id" :value="category.id">{{ category.name }}</option>
                </select>
                <p v-if="form.errors.category_id" class="mt-1 text-sm text-red-600">{{ form.errors.category_id }}</p>
                <p v-if="form.type && matchingCategories.length === 0" class="mt-1 text-sm text-amber-700">
                    No categories are available for this transaction type.
                </p>
            </div>
            <div>
                <label for="transaction-description" class="mb-1 block text-sm font-medium text-slate-700">Description</label>
                <textarea
                    id="transaction-description"
                    v-model="form.description"
                    rows="2"
                    placeholder="Optional notes..."
                    :class="field"
                ></textarea>
                <p v-if="form.errors.description" class="mt-1 text-sm text-red-600">{{ form.errors.description }}</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="transaction-units" class="mb-1 block text-sm font-medium text-slate-700">Units</label>
                    <input id="transaction-units" v-model="form.units" type="number" step="0.01" :class="field" />
                    <p class="mt-1 text-xs text-slate-500">Income units default to −1; adjust if needed.</p>
                    <p v-if="form.errors.units" class="mt-1 text-sm text-red-600">{{ form.errors.units }}</p>
                </div>
                <div>
                    <label for="transaction-unit-cost" class="mb-1 block text-sm font-medium text-slate-700">Unit Cost</label>
                    <input id="transaction-unit-cost" v-model="form.unit_cost" type="number" min="0" step="0.01" :class="field" />
                    <p v-if="form.errors.unit_cost" class="mt-1 text-sm text-red-600">{{ form.errors.unit_cost }}</p>
                </div>
            </div>
            <div>
                <label for="transaction-amount" class="mb-1 block text-sm font-medium text-slate-700"
                    >Amount (KSh) <span class="text-red-600">*</span></label
                >
                <input
                    id="transaction-amount"
                    v-model="form.amount"
                    type="number"
                    min="0.01"
                    step="0.01"
                    required
                    placeholder="0.00"
                    :class="field"
                />
                <p v-if="form.errors.amount" class="mt-1 text-sm text-red-600">{{ form.errors.amount }}</p>
            </div>
        </form>
        <template #footer="{ requestClose }">
            <button type="button" class="rounded-lg bg-slate-200 px-4 py-2 text-sm text-slate-800 hover:bg-slate-300" @click="requestClose">
                Cancel
            </button>
            <button
                type="button"
                :disabled="form.processing || !form.type || !form.category_id || matchingCategories.length === 0"
                class="inline-flex items-center gap-2 rounded-lg bg-green-600 px-4 py-2 text-sm font-medium text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:opacity-60"
                @click="submit"
            >
                <LoaderCircle v-if="form.processing" class="h-4 w-4 animate-spin" aria-hidden="true" />
                {{ form.processing ? 'Saving...' : 'Save Transaction' }}
            </button>
        </template>
    </BaseModal>
</template>