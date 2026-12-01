<script setup lang="ts">
import BaseModal from './BaseModal.vue';

const props = defineProps<{ show: boolean; name: string; url: string | null }>();
const emit = defineEmits<{ close: [] }>();
</script>

<template>
    <BaseModal
        :show="show"
        :title="name"
        header-class="bg-slate-900 text-white"
        max-width="max-w-6xl"
        backdrop-class="bg-black/80"
        @close="emit('close')"
    >
        <div class="flex min-h-48 items-center justify-center bg-slate-950">
            <img v-if="url" :src="url" :alt="name" class="max-h-[80vh] max-w-full object-contain" />
            <p v-else class="p-8 text-sm text-white">Image unavailable.</p>
        </div>
        <template #footer="{ requestClose }">
            <button type="button" class="rounded-lg bg-slate-200 px-4 py-2 text-sm text-slate-800 hover:bg-slate-300" @click="requestClose">
                Close
            </button>
        </template>
    </BaseModal>
</template>
