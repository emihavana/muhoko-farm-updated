<script setup lang="ts">
import { Combobox, ComboboxButton, ComboboxInput, ComboboxOption, ComboboxOptions } from '@headlessui/vue';
import { Check, ChevronDown, X } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Option {
    id: number;
    label: string;
    sublabel?: string | null; // optional badge, e.g. tag or bull code
}

const props = withDefaults(
    defineProps<{
        modelValue: number | null;
        options: Option[];
        placeholder: string;
        emptyLabel?: string;
    }>(),
    { emptyLabel: '' },
);

const emit = defineEmits<{ 'update:modelValue': [value: number | null] }>();
const query = ref('');

const filteredOptions = computed(() => {
    const search = query.value.trim().toLowerCase();
    if (!search) return props.options;
    return props.options.filter((option) => `${option.label} ${option.sublabel ?? ''}`.toLowerCase().includes(search));
});

function displayValue(id: number | null): string {
    const option = props.options.find((o) => o.id === id);
    if (!option) return '';
    return option.sublabel ? `${option.label} (${option.sublabel})` : option.label;
}

function updateQuery(event: Event): void {
    query.value = (event.target as HTMLInputElement).value;
}

function choose(value: number | null): void {
    emit('update:modelValue', value);
    query.value = '';
}
</script>

<template>
    <!-- The border is drawn once, on this wrapper. The input inside has none, so there is never a double border. -->
    <Combobox
        as="div"
        :model-value="modelValue"
        nullable
        class="relative rounded-lg border border-slate-300 bg-white text-sm focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-500/25"
        @update:model-value="choose"
    >
        <div class="relative">
            <ComboboxInput
                class="w-full rounded-lg border-0 bg-transparent py-2 pr-16 pl-3 text-sm text-farm-dark shadow-none placeholder:text-slate-400 focus:ring-0 focus:outline-none"
                :display-value="displayValue"
                :placeholder="placeholder"
                autocomplete="off"
                @change="updateQuery"
                @blur="query = ''"
            />
            <button
                v-if="modelValue !== null"
                type="button"
                aria-label="Clear selection"
                tabindex="-1"
                class="absolute inset-y-0 right-8 grid w-6 place-items-center text-slate-400 hover:text-slate-600"
                @click.stop="choose(null)"
            >
                <X class="h-4 w-4" aria-hidden="true" />
            </button>
            <ComboboxButton class="absolute inset-y-0 right-0 grid w-8 place-items-center text-slate-400 hover:text-slate-600">
                <ChevronDown class="h-4 w-4" aria-hidden="true" />
            </ComboboxButton>
        </div>

        <ComboboxOptions
            class="absolute top-full right-0 left-0 z-20 mt-1 max-h-56 overflow-auto rounded-lg border border-slate-200 bg-white py-1 text-sm shadow-lg focus:outline-none"
        >
            <ComboboxOption v-if="emptyLabel && !query" :value="null" as="template" v-slot="{ active }">
                <li class="cursor-pointer px-3 py-2 italic" :class="active ? 'bg-slate-100 text-slate-900' : 'text-slate-500'">
                    {{ emptyLabel }}
                </li>
            </ComboboxOption>

            <ComboboxOption v-for="option in filteredOptions" :key="option.id" :value="option.id" as="template" v-slot="{ active, selected }">
                <li
                    class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2"
                    :class="active ? 'bg-farm-primary text-white' : 'text-slate-800'"
                >
                    <span class="flex min-w-0 items-center gap-2">
                        <span class="truncate" :class="selected ? 'font-semibold' : 'font-medium'">{{ option.label }}</span>
                        <span
                            v-if="option.sublabel"
                            class="shrink-0 rounded px-1.5 py-0.5 text-xs"
                            :class="active ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-500'"
                        >
                            {{ option.sublabel }}
                        </span>
                    </span>
                    <Check v-if="selected" class="h-4 w-4 shrink-0" aria-hidden="true" />
                </li>
            </ComboboxOption>

            <li v-if="filteredOptions.length === 0" class="px-3 py-3 text-center text-slate-500">No matches found.</li>
        </ComboboxOptions>
    </Combobox>
</template>