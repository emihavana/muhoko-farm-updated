<script setup lang="ts">
import type { HTMLAttributes } from 'vue';

defineOptions({
    inheritAttrs: false,
});

interface Props {
    className?: HTMLAttributes['class'];
}

defineProps<Props>();
</script>

<template>
    <img
        src="/images/muhoko-logo.jpg"
        alt="Muhoko Dairy Farm logo"
        :class="['object-contain', className]"
        v-bind="$attrs"
    />
</template>
