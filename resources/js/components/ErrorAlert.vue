<script setup lang="ts">
import { AlertCircle } from '@lucide/vue';

defineProps<{
    title?: string;
    message: string;
}>();
</script>

<template>
    <div
        class="flex items-start gap-3 rounded-lg border border-destructive/30 bg-destructive/5 p-4 text-sm text-destructive"
    >
        <AlertCircle class="mt-0.5 size-4 shrink-0" />
        <div>
            <p v-if="title" class="font-medium">{{ title }}</p>
            <p class="whitespace-pre-line">{{ message }}</p>
        </div>
    </div>
</template>
