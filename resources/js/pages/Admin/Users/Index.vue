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

type Role = { id: string; name: string; slug: string; is_super_admin: boolean };
type UserRow = {
    id: string;
    name: string;
    email: string;
    is_active: boolean;
    role?: Role | null;
};
type Paginated<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    users: Paginated<UserRow>;
    filters: { search?: string | null };
}>();

const search = ref(props.filters.search ?? '');
let timer: number | undefined;
watch(search, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
        router.get(
            '/admin/users',
            { search: search.value || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 350);
});

function destroyUser(id: string) {
    if (!confirm('Deactivate this user?')) return;
    router.delete(`/admin/users/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Users" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Users</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola user, role, dan status aktif.
                </p>
            </div>
            <Button as-child
                ><Link href="/admin/users/create"
                    ><Plus class="mr-2 size-4" />Add User</Link
                ></Button
            >
        </div>

        <Card>
            <CardHeader
                class="gap-3 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <CardTitle>User List</CardTitle>
                    <CardDescription
                        >Search by name or email. Gunakan prefix
                        <code>===</code> untuk exact match.</CardDescription
                    >
                </div>
                <div class="w-full sm:w-72">
                    <Input v-model="search" placeholder="Search users..." />
                </div>
            </CardHeader>
            <CardContent class="space-y-4">
                <div v-if="users.data.length" class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b text-left text-muted-foreground"
                            >
                                <th class="py-2 pr-4 font-medium">Name</th>
                                <th class="py-2 pr-4 font-medium">Email</th>
                                <th class="py-2 pr-4 font-medium">Role</th>
                                <th class="py-2 pr-4 font-medium">Status</th>
                                <th class="py-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="user in users.data"
                                :key="user.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-2 pr-4 font-medium">
                                    {{ user.name }}
                                </td>
                                <td class="py-2 pr-4 text-muted-foreground">
                                    {{ user.email }}
                                </td>
                                <td class="py-2 pr-4">
                                    {{ user.role?.name ?? '-' }}
                                </td>
                                <td class="py-2 pr-4">
                                    <StatusBadge
                                        :status="
                                            user.is_active
                                                ? 'active'
                                                : 'inactive'
                                        "
                                    />
                                </td>
                                <td class="py-2">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            as-child
                                        >
                                            <Link
                                                :href="`/admin/users/${user.id}/edit`"
                                                ><Pencil
                                                    class="mr-1 size-3.5"
                                                />Edit</Link
                                            >
                                        </Button>
                                        <Button
                                            variant="destructive"
                                            size="sm"
                                            @click="destroyUser(user.id)"
                                        >
                                            <Trash2
                                                class="mr-1 size-3.5"
                                            />Deactivate
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="No users found"
                    description="Coba ubah pencarian atau tambah user baru."
                />
                <Pagination :links="users.links" />
            </CardContent>
        </Card>
    </div>
</template>
