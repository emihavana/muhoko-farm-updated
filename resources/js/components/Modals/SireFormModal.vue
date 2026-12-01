<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { LoaderCircle } from 'lucide-vue-next';
import { watch } from 'vue';
import BaseModal from './BaseModal.vue';

interface Sire {
    id: number;
    name: string;
    breed: string | null;
    bull_code: string | null;
    notes: string | null;
}

const props = defineProps<{ show: boolean; sire: Sire | null }>();
const emit = defineEmits<{ close: [] }>();
const form = useForm({ name: '', breed: '', bull_code: '', notes: '' });

watch(
    () => [props.show, props.sire] as const,
    ([show, sire]) => {
        if (!show) return;
        form.defaults({
            name: sire?.name ?? '',
            breed: sire?.breed ?? '',
            bull_code: sire?.bull_code ?? '',
            notes: sire?.notes ?? '',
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

    if (props.sire) {
        form.put(route('sires.update', props.sire.id), options);
    } else {
        form.post(route('sires.store'), options);
    }
}
</script>

<template>
    <BaseModal
        :show="show"
        :title="sire ? 'Edit Sire' : 'Add New Sire'"
        header-class="bg-farm-primary text-white"
        :dirty="form.isDirty"
        @close="emit('close')"
    >
        <form class="space-y-4" @submit.prevent="submit">
            <div>
                <label for="sire-name" class="mb-1 block text-sm font-medium text-slate-700">Name</label>
                <input
                    id="sire-name"
                    v-model="form.name"
                    data-autofocus
                    required
                    maxlength="100"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p v-if="form.errors.name" class="mt-1 text-sm text-red-600">{{ form.errors.name }}</p>
            </div>
            <div>
                <label for="sire-breed" class="mb-1 block text-sm font-medium text-slate-700">Breed</label>
                <input
                    id="sire-breed"
                    v-model="form.breed"
                    maxlength="50"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p v-if="form.errors.breed" class="mt-1 text-sm text-red-600">{{ form.errors.breed }}</p>
            </div>
            <div>
                <label for="sire-code" class="mb-1 block text-sm font-medium text-slate-700">Bull Code</label>
                <input
                    id="sire-code"
                    v-model="form.bull_code"
                    maxlength="50"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                />
                <p v-if="form.errors.bull_code" class="mt-1 text-sm text-red-600">{{ form.errors.bull_code }}</p>
            </div>
            <div>
                <label for="sire-notes" class="mb-1 block text-sm font-medium text-slate-700">Notes</label>
                <textarea
                    id="sire-notes"
                    v-model="form.notes"
                    rows="3"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-blue-500 focus:ring-blue-500"
                ></textarea>
                <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600">{{ form.errors.notes }}</p>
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
