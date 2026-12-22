<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';

type FailRow = {
    id: string;
    user_id?: string | null;
    permission_access_id?: string | null;
    status_code?: string | number | null;
    current_route?: string | null;
    full_url?: string | null;
    hits: number;
    created_at?: string | null;
    updated_at?: string | null;
};
type Paginated<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    permissionFails: Paginated<FailRow>;
    filters: { search?: string | null };
}>();

const search = ref(props.filters.search ?? '');
let timer: number | undefined;
watch(search, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
        router.get(
            '/admin/permission-fails',
            { search: search.value || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 350);
});

function destroyFail(id: string) {
    if (!confirm('Delete this permission fail log?')) return;
    router.delete(`/admin/permission-fails/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Permission Fails" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                Permission Fails
            </h1>
            <p class="text-sm text-muted-foreground">
                Log akses ditolak (403/404) dari middleware PermissionCheck.
            </p>
        </div>

        <Card>
            <CardHeader
                class="gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle>Fail Log</CardTitle>
                    <CardDescription
                        >Dipakai untuk audit route yang sering ditolak / belum
                        dipetakan.</CardDescription
                    >
                </div>
                <div class="w-full sm:w-72">
                    <Input
                        v-model="search"
                        placeholder="Search user/route/url..."
                    />
                </div>
            </CardHeader>
            <CardContent class="space-y-4">
                <div v-if="permissionFails.data.length" class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b text-left text-muted-foreground"
                            >
                                <th class="py-2 pr-3 font-medium">Status</th>
                                <th class="py-2 pr-3 font-medium">Route</th>
                                <th class="py-2 pr-3 font-medium">URL</th>
                                <th class="py-2 pr-3 font-medium">User ID</th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    Hits
                                </th>
                                <th class="py-2 text-right font-medium">
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="row in permissionFails.data"
                                :key="row.id"
                                class="border-b align-top last:border-0"
                            >
                                <td class="py-2 pr-3">
                                    <StatusBadge
                                        :status="
                                            String(row.status_code ?? '403')
                                        "
                                    />
                                </td>
                                <td class="py-2 pr-3 font-mono text-xs">
                                    {{ row.current_route || '-' }}
                                </td>
                                <td
                                    class="max-w-[28rem] py-2 pr-3 text-xs break-all text-muted-foreground"
                                >
                                    {{ row.full_url || '-' }}
                                </td>
                                <td class="py-2 pr-3 font-mono text-xs">
                                    {{ row.user_id || '-' }}
                                </td>
                                <td class="py-2 pr-3 text-right font-semibold">
                                    {{ row.hits }}
                                </td>
                                <td class="py-2 text-right">
                                    <Button
                                        variant="destructive"
                                        size="sm"
                                        @click="destroyFail(row.id)"
                                    >
                                        <Trash2 class="mr-1 size-3.5" />Delete
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="No permission fails"
                    description="Belum ada akses yang ditolak."
                />
                <Pagination :links="permissionFails.links" />
            </CardContent>
        </Card>
    </div>
</template>
