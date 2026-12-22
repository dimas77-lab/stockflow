<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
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

type RoleRow = {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    is_super_admin: boolean;
};
type Paginated<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    roles: Paginated<RoleRow>;
    filters: { search?: string | null };
}>();

const search = ref(props.filters.search ?? '');
let timer: number | undefined;
watch(search, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
        router.get(
            '/admin/roles',
            { search: search.value || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 350);
});

function destroyRole(id: string) {
    if (!confirm('Delete this role?')) return;
    router.delete(`/admin/roles/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Roles" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Roles</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola role dan flag super admin.
                </p>
            </div>
            <Button as-child
                ><Link href="/admin/roles/create"
                    ><Plus class="mr-2 size-4" />Add Role</Link
                ></Button
            >
        </div>

        <Card>
            <CardHeader
                class="gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle>Role List</CardTitle>
                    <CardDescription
                        >Search by name/slug/description. Prefix
                        <code>===</code> untuk exact match.</CardDescription
                    >
                </div>
                <div class="w-full sm:w-72">
                    <Input v-model="search" placeholder="Search roles..." />
                </div>
            </CardHeader>
            <CardContent class="space-y-4">
                <div v-if="roles.data.length" class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b text-left text-muted-foreground"
                            >
                                <th class="py-2 pr-4 font-medium">Name</th>
                                <th class="py-2 pr-4 font-medium">Slug</th>
                                <th class="py-2 pr-4 font-medium">
                                    Super Admin
                                </th>
                                <th class="py-2 pr-4 font-medium">
                                    Description
                                </th>
                                <th class="py-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="role in roles.data"
                                :key="role.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-2 pr-4 font-medium">
                                    {{ role.name }}
                                </td>
                                <td class="py-2 pr-4 font-mono text-xs">
                                    {{ role.slug }}
                                </td>
                                <td class="py-2 pr-4">
                                    <StatusBadge
                                        :status="
                                            role.is_super_admin
                                                ? 'active'
                                                : 'inactive'
                                        "
                                    />
                                </td>
                                <td class="py-2 pr-4 text-muted-foreground">
                                    {{ role.description || '-' }}
                                </td>
                                <td class="py-2">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            as-child
                                        >
                                            <Link
                                                :href="`/admin/roles/${role.id}/edit`"
                                                ><Pencil
                                                    class="mr-1 size-3.5"
                                                />Edit</Link
                                            >
                                        </Button>
                                        <Button
                                            variant="destructive"
                                            size="sm"
                                            @click="destroyRole(role.id)"
                                        >
                                            <Trash2
                                                class="mr-1 size-3.5"
                                            />Delete
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="No roles found"
                    description="Buat role untuk mulai mengatur akses."
                />
                <Pagination :links="roles.links" />
            </CardContent>
        </Card>
    </div>
</template>
