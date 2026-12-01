<script setup lang="ts">
import { Dialog, DialogPanel, DialogTitle, TransitionChild, TransitionRoot } from '@headlessui/vue';
import { X } from 'lucide-vue-next';
import { nextTick, ref, watch } from 'vue';

const props = withDefaults(
    defineProps<{
        show: boolean;
        title: string;
        headerClass?: string;
        maxWidth?: string;
        dirty?: boolean;
        backdropClass?: string;
        mobileCentered?: boolean;
    }>(),
    {
        headerClass: 'bg-farm-primary text-white',
        maxWidth: 'max-w-lg',
        dirty: false,
        backdropClass: 'bg-black/50 backdrop-blur-sm',
        mobileCentered: false,
    },
);

const emit = defineEmits<{ close: [] }>();
const panelRef = ref<HTMLElement | null>(null);
const initialFocus = ref<HTMLElement | null>(null);

watch(
    () => props.show,
    async (show) => {
        if (!show) return;
        await nextTick();
        initialFocus.value = panelRef.value?.querySelector<HTMLElement>('[data-autofocus]') ?? null;
    },
);

function requestClose(): void {
    if (props.dirty && !window.confirm('Discard changes?')) return;
    emit('close');
}
</script>

<template>
    <TransitionRoot :show="show" appear as="template">
        <Dialog :initial-focus="initialFocus" class="relative z-50" @close="requestClose">
            <TransitionChild
                as="template"
                enter="duration-200 ease-out"
                enter-from="opacity-0"
                enter-to="opacity-100"
                leave="duration-150 ease-in"
                leave-from="opacity-100"
                leave-to="opacity-0"
            >
                <div class="fixed inset-0" :class="backdropClass" />
            </TransitionChild>

            <div class="fixed inset-0 z-10 overflow-y-auto">
                <div class="flex min-h-full justify-center" :class="mobileCentered ? 'items-center p-4' : 'items-end sm:items-center sm:p-4'">
                    <TransitionChild
                        as="template"
                        enter="duration-300 ease-out"
                        :enter-from="mobileCentered ? 'opacity-0 scale-95' : 'translate-y-full opacity-0 sm:translate-y-4 sm:scale-95'"
                        :enter-to="mobileCentered ? 'opacity-100 scale-100' : 'translate-y-0 opacity-100 sm:scale-100'"
                        leave="duration-200 ease-in"
                        :leave-from="mobileCentered ? 'opacity-100 scale-100' : 'translate-y-0 opacity-100 sm:scale-100'"
                        :leave-to="mobileCentered ? 'opacity-0 scale-95' : 'translate-y-full opacity-0 sm:translate-y-4 sm:scale-95'"
                    >
                        <DialogPanel
                            class="flex max-h-[90vh] w-full flex-col overflow-hidden bg-white shadow-2xl"
                            :class="[maxWidth, mobileCentered ? 'rounded-xl' : 'rounded-t-xl sm:rounded-xl']"
                        >
                            <header class="flex shrink-0 items-center justify-between gap-3 rounded-t-xl px-5 py-3" :class="headerClass">
                                <DialogTitle as="h3" class="min-w-0 truncate font-semibold">{{ title }}</DialogTitle>
                                <button
                                    type="button"
                                    aria-label="Close dialog"
                                    class="shrink-0 rounded-md p-1 transition hover:bg-black/10 focus:outline-none focus:ring-2 focus:ring-current"
                                    @click="requestClose"
                                >
                                    <X class="h-5 w-5" aria-hidden="true" />
                                </button>
                            </header>
                            <div ref="panelRef" class="flex-1 space-y-4 overflow-y-auto p-5">
                                <slot :request-close="requestClose" />
                            </div>
                            <footer v-if="$slots.footer" class="flex shrink-0 justify-end gap-2 border-t border-slate-200 px-5 py-3">
                                <slot name="footer" :request-close="requestClose" />
                            </footer>
                        </DialogPanel>
                    </TransitionChild>
                </div>
            </div>
        </Dialog>
    </TransitionRoot>
</template>
