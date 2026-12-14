<script setup lang="ts">
import AppLogoIcon from '@/components/AppLogoIcon.vue';

interface Props {
    class?: string;
}

defineProps<Props>();
</script>

<template>
    <div class="flex min-w-0 items-center gap-2">
        <AppLogoIcon class="h-8 w-8 shrink-0 rounded-full bg-white" />
        <div class="ml-1 grid flex-1 text-left text-sm">
            <span class="mb-0.5 truncate font-semibold leading-none">Muhoko Farm</span>
        </div>
    </div>
</template>
