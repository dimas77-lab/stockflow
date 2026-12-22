<script setup lang="ts">
import { LoaderCircle } from '@lucide/vue';

withDefaults(
    defineProps<{
        label?: string;
    }>(),
    {
        label: 'Loading...',
    },
);
</script>

<template>
    <div class="flex items-center gap-2 text-sm text-muted-foreground">
        <LoaderCircle class="size-4 animate-spin" />
        <span>{{ label }}</span>
    </div>
</template>
