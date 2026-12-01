<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { ref } from 'vue';
import BaseModal from './BaseModal.vue';

const props = defineProps<{
    show: boolean;
    itemName: string;
    deleteUrl: string;
}>();

const emit = defineEmits<{ close: [] }>();
const processing = ref(false);

function remove(): void {
    router.delete(props.deleteUrl, {
        preserveScroll: true,
        onStart: () => (processing.value = true),
        onFinish: () => (processing.value = false),
        onSuccess: () => emit('close'),
    });
}
</script>

<template>
    <BaseModal :show="show" title="Confirm Delete" header-class="bg-farm-danger text-white" @close="emit('close')">
        <p class="text-sm text-slate-700">
            Are you sure you want to delete <span class="font-semibold">{{ itemName }}</span
            >? This action cannot be undone.
        </p>
        <template #footer>
            <button
                type="button"
                class="rounded-lg bg-slate-200 px-4 py-2 text-sm font-medium text-slate-800 hover:bg-slate-300"
                :disabled="processing"
                @click="emit('close')"
            >
                Cancel
            </button>
            <button
                type="button"
                class="rounded-lg bg-farm-danger px-4 py-2 text-sm font-medium text-white hover:brightness-90 disabled:opacity-60"
                :disabled="processing"
                @click="remove"
            >
                {{ processing ? 'Deleting…' : 'Delete' }}
            </button>
        </template>
    </BaseModal>
</template>
