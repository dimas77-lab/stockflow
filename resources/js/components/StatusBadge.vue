<script setup lang="ts">
import { computed } from 'vue';
import { Badge } from '@/components/ui/badge';

const props = defineProps<{
    status: string;
}>();

const variant = computed(() => {
    const s = props.status.toLowerCase();
    if (
        ['active', 'completed', 'fulfilled', 'success', 'done', 'in'].includes(
            s,
        )
    )
        return 'default' as const;
    if (['pending', 'draft', 'queued', 'processing', 'low'].includes(s))
        return 'secondary' as const;
    if (
        [
            'inactive',
            'cancelled',
            'failed',
            'out',
            'danger',
            '403',
            '404',
        ].includes(s)
    )
        return 'destructive' as const;
    return 'outline' as const;
});

const label = computed(() =>
    props.status
        .replace(/[_-]+/g, ' ')
        .replace(/\b\w/g, (c) => c.toUpperCase()),
);
</script>

<template>
    <Badge :variant="variant">{{ label }}</Badge>
</template>
