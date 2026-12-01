<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { X } from 'lucide-vue-next';
import { onBeforeUnmount, ref, watch } from 'vue';

const page = usePage<{ flash: { success?: string | null } }>();
const message = ref('');
let timeout: ReturnType<typeof setTimeout> | undefined;

watch(
    () => page.props.flash?.success,
    (value) => {
        if (!value) return;
        message.value = value;
        if (timeout) clearTimeout(timeout);
        timeout = setTimeout(() => (message.value = ''), 4000);
    },
);

onBeforeUnmount(() => {
    if (timeout) clearTimeout(timeout);
});
</script>

<template>
    <Transition
        enter-active-class="transition duration-200 ease-out"
        enter-from-class="-translate-y-2 opacity-0"
        enter-to-class="translate-y-0 opacity-100"
        leave-active-class="transition duration-150 ease-in"
        leave-from-class="translate-y-0 opacity-100"
        leave-to-class="-translate-y-2 opacity-0"
    >
        <div
            v-if="message"
            role="status"
            class="fixed right-4 top-4 z-[70] flex max-w-[calc(100vw-2rem)] items-start gap-3 rounded-lg bg-farm-success px-4 py-3 text-sm font-medium text-white shadow-xl"
        >
            <span>{{ message }}</span>
            <button type="button" aria-label="Dismiss notification" class="shrink-0" @click="message = ''">
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
        </div>
    </Transition>
</template>
