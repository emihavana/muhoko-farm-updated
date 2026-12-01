<script setup lang="ts">
import Button from '@/components/ui/button/Button.vue';
import { cn } from '@/lib/utils';
import { Menu, PanelLeft } from 'lucide-vue-next';
import type { HTMLAttributes } from 'vue';
import { useSidebar } from './utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();

const { toggleSidebar } = useSidebar();
</script>

<template>
    <Button
        data-sidebar="trigger"
        variant="ghost"
        size="icon"
        :class="cn('h-9 w-9 text-slate-700 hover:bg-slate-100 hover:text-slate-900 md:h-8 md:w-8', props.class)"
        @click="toggleSidebar"
    >
        <Menu class="size-5 md:hidden" aria-hidden="true" />
        <PanelLeft class="hidden md:block" aria-hidden="true" />
        <span class="sr-only">Toggle Sidebar</span>
    </Button>
</template>
