<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

defineProps<{
    links?: PaginationLink[];
}>();
</script>

<template>
    <nav
        v-if="links && links.length > 3"
        class="flex flex-wrap items-center gap-1"
    >
        <template v-for="(link, index) in links" :key="index">
            <span
                v-if="!link.url"
                class="inline-flex h-9 min-w-9 items-center justify-center rounded-md border px-3 text-sm text-muted-foreground"
                v-html="link.label"
            />
            <Link
                v-else
                :href="link.url"
                class="inline-flex h-9 min-w-9 items-center justify-center rounded-md border px-3 text-sm transition-colors"
                :class="
                    link.active
                        ? 'border-primary bg-primary text-primary-foreground'
                        : 'bg-background hover:bg-accent'
                "
                preserve-scroll
                preserve-state
                v-html="link.label"
            />
        </template>
    </nav>
</template>
