<script setup lang="ts">
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import ChristmasDecor from '@/components/ChristmasDecor.vue';
import FlashToast from '@/components/FlashToast.vue';
import type { BreadcrumbItemType } from '@/types';

interface Props {
    breadcrumbs?: BreadcrumbItemType[];
}

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
        <FlashToast />
        <ChristmasDecor />
    </AppLayout>
</template>