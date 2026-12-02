<script setup lang="ts">
import BaseModal from './BaseModal.vue';

interface Sire {
    name: string | null;
    breed: string | null;
    bullCode: string | null;
    notes: string | null;
}

defineProps<{ show: boolean; sire: Sire | null }>();
const emit = defineEmits<{ close: [] }>();
</script>

<template>
    <BaseModal :show="show" title="Sire Details" header-class="bg-farm-primary text-white" mobile-centered @close="emit('close')">
        <dl v-if="sire" class="divide-y divide-slate-200 rounded-lg border border-slate-300 bg-white px-4 text-sm">
            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">Name</dt>
                <dd class="col-span-2 text-slate-900">{{ sire.name || '—' }}</dd>
            </div>
            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">Breed</dt>
                <dd class="col-span-2 text-slate-900">{{ sire.breed || '—' }}</dd>
            </div>
            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">Bull Code</dt>
                <dd class="col-span-2 text-slate-900">{{ sire.bullCode || '—' }}</dd>
            </div>
            <div class="grid grid-cols-3 gap-3 py-3">
                <dt class="font-medium text-slate-500">Notes</dt>
                <dd class="col-span-2 whitespace-pre-wrap text-slate-900">{{ sire.notes || '—' }}</dd>
            </div>
        </dl>
        <template #footer="{ requestClose }">
            <button type="button" class="rounded-lg bg-slate-200 px-4 py-2 text-sm text-slate-800 hover:bg-slate-300" @click="requestClose">
                Close
            </button>
        </template>
    </BaseModal>
</template>