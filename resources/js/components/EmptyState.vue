<script setup lang="ts">
import { Inbox } from '@lucide/vue';

withDefaults(
    defineProps<{
        title?: string;
        description?: string;
    }>(),
    {
        title: 'No data',
        description: 'There is nothing to show yet.',
    },
);
</script>

<template>
    <div
        class="flex flex-col items-center justify-center rounded-xl border border-dashed p-10 text-center"
    >
        <div class="mb-3 rounded-full bg-muted p-3 text-muted-foreground">
            <Inbox class="size-6" />
        </div>
        <h3 class="text-sm font-semibold">{{ title }}</h3>
        <p class="mt-1 max-w-sm text-sm text-muted-foreground">
            {{ description }}
        </p>
        <div v-if="$slots.action" class="mt-4">
            <slot name="action" />
        </div>
    </div>
</template>
