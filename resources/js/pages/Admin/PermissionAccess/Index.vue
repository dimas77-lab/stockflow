<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import ErrorAlert from '@/components/ErrorAlert.vue';
import Pagination from '@/components/Pagination.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Role = { id: string; name: string; slug: string; is_super_admin: boolean };
type User = { id: string; name: string; email: string; role?: Role | null };
type Permission = {
    id: string;
    permission_access_name: string;
    permission_access_route_name: string;
    permission_access_full_route_name: string | null;
    permission_access_full_name: string | null;
    permission_access_child_number: number;
    parent_permission_accesses_id: string | null;
};
type Paginated<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    permissionAccesses: Paginated<Permission>;
    roles: Role[];
    users: User[];
    filters: { search?: string | null; user_search?: string | null };
}>();

const page = usePage();
const flashError = computed(
    () => (page.props.flash as any)?.error as string | null,
);

const search = ref(props.filters.search ?? '');
const userSearch = ref(props.filters.user_search ?? '');
const assignmentType = ref<'role' | 'user'>('role');
const selectedUserId = ref(props.users[0]?.id ?? '');
let timer: number | undefined;
watch([search, userSearch], () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => {
        router.get(
            '/admin/permission-access',
            {
                search: search.value || undefined,
                user_search: userSearch.value || undefined,
            },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 350);
});

const selectedRoleId = ref(props.roles[0]?.id ?? '');
const assigned = ref<Set<string>>(new Set());
const loadingAssigned = ref(false);
const toggling = ref<string | null>(null);
const errorMsg = ref<string | null>(null);
const targetId = computed(() =>
    assignmentType.value === 'role'
        ? selectedRoleId.value
        : selectedUserId.value,
);

async function loadAssigned() {
    if (!targetId.value) {
        assigned.value = new Set();
        return;
    }
    loadingAssigned.value = true;
    errorMsg.value = null;
    try {
        const res = await fetch(
            `/api/admin/${assignmentType.value}s/${targetId.value}`,
            {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            },
        );
        if (!res.ok)
            throw new Error(
                `Failed to load ${assignmentType.value} permissions (${res.status})`,
            );
        const json = await res.json();
        const perms = (json.data?.permission_accesses ?? []) as Permission[];
        assigned.value = new Set(perms.map((p) => String(p.id)));
    } catch (e: any) {
        errorMsg.value = e?.message ?? 'Failed to load role permissions.';
    } finally {
        loadingAssigned.value = false;
    }
}

watch(
    [assignmentType, selectedRoleId, selectedUserId],
    () => {
        void loadAssigned();
    },
    { immediate: true },
);
watch(
    () => props.users,
    (users) => {
        if (!users.some((user) => user.id === selectedUserId.value)) {
            selectedUserId.value = users[0]?.id ?? '';
        }
    },
);

function csrf(): string {
    const m = document.querySelector(
        'meta[name="csrf-token"]',
    ) as HTMLMetaElement | null;
    return m?.content ?? '';
}

async function toggleAssignment(permissionId: string) {
    if (!targetId.value) return;
    toggling.value = permissionId;
    errorMsg.value = null;
    try {
        const res = await fetch(
            `/api/admin/permission-access/${permissionId}/toggle-${assignmentType.value}`,
            {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': csrf(),
                },
                credentials: 'same-origin',
                body: JSON.stringify({
                    [`${assignmentType.value}_id`]: targetId.value,
                }),
            },
        );
        if (!res.ok) {
            const j = await res.json().catch(() => ({}));
            throw new Error(j.message || `Toggle failed (${res.status})`);
        }
        await loadAssigned();
    } catch (e: any) {
        errorMsg.value = e?.message ?? 'Toggle failed.';
    } finally {
        toggling.value = null;
    }
}

function destroyPermission(id: string) {
    if (!confirm('Delete this permission access?')) return;
    router.delete(`/admin/permission-access/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Permission Access" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    Permission Access
                </h1>
                <p class="text-sm text-muted-foreground">
                    Daftar permission route dan toggle akses per role (tree
                    toggle via API).
                </p>
            </div>
            <Button as-child
                ><Link href="/admin/permission-access/create"
                    ><Plus class="mr-2 size-4" />Add Permission</Link
                ></Button
            >
        </div>

        <ErrorAlert v-if="flashError" :message="flashError" />
        <ErrorAlert v-if="errorMsg" :message="errorMsg" />

        <Card>
            <CardHeader
                class="gap-3 lg:flex-row lg:items-end lg:justify-between"
            >
                <div>
                    <CardTitle>Permission Tree / List</CardTitle>
                    <CardDescription
                        >Pilih role atau user, lalu atur route yang boleh
                        diakses. Parent mencakup semua child; perubahan role
                        menyinkronkan ulang akses user terkait.</CardDescription
                    >
                </div>
                <div class="grid w-full gap-3 sm:grid-cols-2 lg:w-auto">
                    <div class="space-y-1">
                        <Label for="assignment_type">Atur akses untuk</Label>
                        <select
                            id="assignment_type"
                            v-model="assignmentType"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm sm:w-56"
                        >
                            <option value="role">Role</option>
                            <option value="user">User khusus</option>
                        </select>
                    </div>
                    <div v-if="assignmentType === 'role'" class="space-y-1">
                        <Label for="role">Role</Label>
                        <select
                            id="role"
                            v-model="selectedRoleId"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm sm:w-56"
                        >
                            <option
                                v-for="r in roles"
                                :key="r.id"
                                :value="r.id"
                            >
                                {{ r.name }}
                            </option>
                        </select>
                    </div>
                    <div v-else class="space-y-1">
                        <Label for="user">User</Label>
                        <select
                            id="user"
                            v-model="selectedUserId"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm sm:w-56"
                        >
                            <option
                                v-for="user in users"
                                :key="user.id"
                                :value="user.id"
                            >
                                {{ user.name }} ·
                                {{ user.role?.name || 'No role' }}
                            </option>
                        </select>
                    </div>
                    <div v-if="assignmentType === 'user'" class="space-y-1">
                        <Label for="user_search">Cari user</Label>
                        <Input
                            id="user_search"
                            v-model="userSearch"
                            placeholder="Cari nama atau email..."
                            class="sm:w-56"
                        />
                    </div>
                    <div class="space-y-1">
                        <Label for="search">Search</Label>
                        <Input
                            id="search"
                            v-model="search"
                            placeholder="Cari permission atau route..."
                            class="sm:w-72"
                        />
                    </div>
                </div>
            </CardHeader>
            <CardContent class="space-y-4">
                <div
                    v-if="permissionAccesses.data.length"
                    class="overflow-x-auto"
                >
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b text-left text-muted-foreground"
                            >
                                <th class="py-2 pr-3 font-medium">Enabled</th>
                                <th class="py-2 pr-3 font-medium">
                                    Permission / Route
                                </th>
                                <th class="py-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="perm in permissionAccesses.data"
                                :key="perm.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-2 pr-3">
                                    <input
                                        type="checkbox"
                                        class="size-4 rounded border-input align-middle"
                                        :checked="assigned.has(String(perm.id))"
                                        :disabled="
                                            !targetId ||
                                            toggling === perm.id ||
                                            loadingAssigned
                                        "
                                        @change="toggleAssignment(perm.id)"
                                    />
                                </td>
                                <td class="py-2 pr-3">
                                    <div
                                        :style="{
                                            paddingInlineStart: `${Math.min(perm.permission_access_child_number, 5) * 16}px`,
                                        }"
                                    >
                                        <div class="font-medium">
                                            {{ perm.permission_access_name }}
                                        </div>
                                        <div
                                            class="font-mono text-xs text-muted-foreground"
                                        >
                                            {{
                                                perm.permission_access_full_route_name ||
                                                'Group'
                                            }}
                                        </div>
                                    </div>
                                </td>
                                <td class="py-2">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            as-child
                                        >
                                            <Link
                                                :href="`/admin/permission-access/${perm.id}/edit`"
                                                ><Pencil
                                                    class="mr-1 size-3.5"
                                                />Edit</Link
                                            >
                                        </Button>
                                        <Button
                                            variant="destructive"
                                            size="sm"
                                            @click="destroyPermission(perm.id)"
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
                    title="No permission access"
                    description="Tambahkan permission access untuk route yang ingin dikontrol."
                />
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs text-muted-foreground">
                        {{
                            loadingAssigned
                                ? `Loading ${assignmentType} permissions...`
                                : `Assigned to selected ${assignmentType}: ${assigned.size}`
                        }}
                    </p>
                    <Pagination :links="permissionAccesses.links" />
                </div>
            </CardContent>
        </Card>
    </div>
</template>
