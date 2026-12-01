<script setup lang="ts">
import { Combobox, ComboboxButton, ComboboxInput, ComboboxOption, ComboboxOptions } from '@headlessui/vue';
import { Check, ChevronDown } from 'lucide-vue-next';
import { computed, ref } from 'vue';

interface Option {
    id: number;
    label: string;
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
    return search ? props.options.filter((option) => option.label.toLowerCase().includes(search)) : props.options;
});

function displayValue(id: number | null): string {
    return props.options.find((option) => option.id === id)?.label ?? '';
}

function updateQuery(event: Event): void {
    query.value = (event.target as HTMLInputElement).value;
}
</script>

<template>
    <Combobox :model-value="modelValue" nullable @update:model-value="emit('update:modelValue', $event)">
        <div class="relative">
            <ComboboxInput
                class="w-full rounded-lg border-slate-300 pr-10 text-sm text-farm-dark focus:border-blue-500 focus:ring-blue-500"
                :display-value="displayValue"
                :placeholder="placeholder"
                @change="updateQuery"
            />
            <ComboboxButton class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500">
                <ChevronDown class="h-4 w-4" aria-hidden="true" />
            </ComboboxButton>
            <ComboboxOptions
                class="absolute z-20 mt-1 max-h-56 w-full overflow-auto rounded-lg border border-slate-200 bg-white py-1 text-sm shadow-lg focus:outline-none"
            >
                <ComboboxOption v-if="emptyLabel" :value="null" as="template" v-slot="{ active }">
                    <li class="cursor-pointer px-3 py-2" :class="active ? 'bg-slate-100 text-slate-900' : 'text-slate-600'">
                        {{ emptyLabel }}
                    </li>
                </ComboboxOption>
                <ComboboxOption v-for="option in filteredOptions" :key="option.id" :value="option.id" as="template" v-slot="{ active, selected }">
                    <li
                        class="flex cursor-pointer items-center justify-between gap-2 px-3 py-2"
                        :class="active ? 'bg-farm-primary text-white' : 'text-slate-800'"
                    >
                        <span class="truncate">{{ option.label }}</span>
                        <Check v-if="selected" class="h-4 w-4 shrink-0" aria-hidden="true" />
                    </li>
                </ComboboxOption>
                <li v-if="filteredOptions.length === 0" class="px-3 py-2 text-slate-500">No matches found.</li>
            </ComboboxOptions>
        </div>
    </Combobox>
</template>
