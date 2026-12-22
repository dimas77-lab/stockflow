<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import ErrorAlert from '@/components/ErrorAlert.vue';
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

type Permission = {
    id: string;
    permission_access_name: string;
    permission_access_route_name: string;
    permission_access_full_route_name: string | null;
    permission_access_full_name: string | null;
    parent_permission_accesses_id: string | null;
};

const props = defineProps<{
    permissionAccess: Permission | null;
    parents: Permission[];
}>();

const isEdit = computed(() => !!props.permissionAccess?.id);

const form = useForm({
    permission_access_name:
        props.permissionAccess?.permission_access_name ?? '',
    permission_access_route_name:
        props.permissionAccess?.permission_access_route_name ?? '',
    parent_permission_accesses_id:
        props.permissionAccess?.parent_permission_accesses_id ?? '',
});

function makeRouteSegment(value: string): string {
    return value
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
}

watch(
    () => form.permission_access_name,
    (name) => {
        form.permission_access_route_name = makeRouteSegment(name);
    },
);

const fullRoutePreview = computed(() => {
    const parent = props.parents.find(
        (item) => item.id === form.parent_permission_accesses_id,
    );
    return [
        parent?.permission_access_full_route_name,
        form.permission_access_route_name,
    ]
        .filter(Boolean)
        .join('.');
});

function submit() {
    if (isEdit.value && props.permissionAccess) {
        form.transform((data) => ({ ...data, _method: 'put' })).post(
            `/admin/permission-access/${props.permissionAccess.id}`,
        );
        return;
    }

    form.post('/admin/permission-access');
}
</script>

<template>
    <Head
        :title="isEdit ? 'Edit Permission Access' : 'Create Permission Access'"
    />
    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{
                    isEdit
                        ? 'Edit Permission Access'
                        : 'Create Permission Access'
                }}
            </h1>
            <p class="text-sm text-muted-foreground">
                Daftarkan node route yang akan dipakai untuk mengatur akses role
                dan user.
            </p>
        </div>

        <ErrorAlert
            v-if="form.hasErrors"
            message="Periksa kembali nama dan parent permission."
        />

        <Card>
            <CardHeader>
                <CardTitle>Permission details</CardTitle>
                <CardDescription
                    >Nama route dibuat otomatis dari nama permission. Pilih
                    parent untuk menyusun izin dalam hierarki.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="space-y-1">
                        <Label for="permission_access_name"
                            >Nama permission</Label
                        >
                        <Input
                            id="permission_access_name"
                            v-model="form.permission_access_name"
                            required
                            autocomplete="off"
                        />
                        <p
                            v-if="form.errors.permission_access_name"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.permission_access_name }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <Label for="permission_access_route_name"
                            >Segmen route otomatis</Label
                        >
                        <Input
                            id="permission_access_route_name"
                            :model-value="form.permission_access_route_name"
                            readonly
                            aria-readonly="true"
                        />
                        <p
                            v-if="form.errors.permission_access_route_name"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.permission_access_route_name }}
                        </p>
                    </div>

                    <div class="space-y-1">
                        <Label for="parent_permission_accesses_id"
                            >Parent permission</Label
                        >
                        <select
                            id="parent_permission_accesses_id"
                            v-model="form.parent_permission_accesses_id"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">Root</option>
                            <option
                                v-for="parent in parents"
                                :key="parent.id"
                                :value="parent.id"
                                :disabled="parent.id === permissionAccess?.id"
                            >
                                {{
                                    parent.permission_access_full_name ||
                                    parent.permission_access_name
                                }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.parent_permission_accesses_id"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.parent_permission_accesses_id }}
                        </p>
                    </div>

                    <p
                        class="rounded-md bg-muted p-3 text-sm text-muted-foreground"
                    >
                        Route permission:
                        <code class="font-mono text-foreground">{{
                            fullRoutePreview || '—'
                        }}</code>
                    </p>

                    <div class="flex items-center gap-2">
                        <Button
                            type="submit"
                            :disabled="
                                form.processing ||
                                !form.permission_access_route_name
                            "
                        >
                            {{
                                form.processing
                                    ? 'Saving...'
                                    : 'Save permission'
                            }}
                        </Button>
                        <Button type="button" variant="outline" as-child
                            ><Link href="/admin/permission-access"
                                >Cancel</Link
                            ></Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
