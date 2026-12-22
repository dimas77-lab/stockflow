<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import ErrorAlert from '@/components/ErrorAlert.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Permission = {
    id: string;
    name: string;
    route_name?: string | null;
    route_path?: string | null;
    parent_id?: string | null;
    type?: string | null;
    description?: string | null;
    sort_order?: number | null;
};

const props = defineProps<{
    permissionAccess: Permission | null;
    parents: Permission[];
}>();

const isEdit = computed(() => !!props.permissionAccess?.id);

const form = useForm({
    name: props.permissionAccess?.name ?? '',
    route_name: props.permissionAccess?.route_name ?? '',
    route_path: props.permissionAccess?.route_path ?? '',
    parent_id: props.permissionAccess?.parent_id ?? '',
    type: props.permissionAccess?.type ?? '',
    description: props.permissionAccess?.description ?? '',
    sort_order: props.permissionAccess?.sort_order ?? 0,
});

function submit() {
    if (isEdit.value && props.permissionAccess) {
        form.transform((d) => ({ ...d, _method: 'put' })).post(`/admin/permission-access/${props.permissionAccess.id}`);
        return;
    }
    form.post('/admin/permission-access');
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Permission Access' : 'Create Permission Access'" />
    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">{{ isEdit ? 'Edit Permission Access' : 'Create Permission Access' }}</h1>
            <p class="text-sm text-muted-foreground">Definisikan route yang diproteksi. Route name dipakai oleh PermissionCheck middleware.</p>
        </div>

        <ErrorAlert v-if="form.hasErrors" message="Periksa kembali input form." />

        <Card>
            <CardHeader>
                <CardTitle>Permission Access Details</CardTitle>
                <CardDescription>Contoh route name: <code>admin.users.index</code>. Kosongkan route name untuk parent/group node.</CardDescription>
            </CardHeader>
            <CardContent>
                <form class="grid gap-4 sm:grid-cols-2" @submit.prevent="submit">
                    <div class="space-y-1 sm:col-span-2">
                        <Label for="name">Name</Label>
                        <Input id="name" v-model="form.name" required />
                        <p v-if="form.errors.name" class="text-sm text-destructive">{{ form.errors.name }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="route_name">Route Name</Label>
                        <Input id="route_name" v-model="form.route_name" placeholder="admin.users.index" />
                        <p v-if="form.errors.route_name" class="text-sm text-destructive">{{ form.errors.route_name }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="route_path">Route Path</Label>
                        <Input id="route_path" v-model="form.route_path" placeholder="/admin/users" />
                        <p v-if="form.errors.route_path" class="text-sm text-destructive">{{ form.errors.route_path }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="parent_id">Parent</Label>
                        <select id="parent_id" v-model="form.parent_id" class="border-input bg-background h-9 w-full rounded-md border px-3 text-sm">
                            <option value="">No parent</option>
                            <option v-for="p in parents" :key="p.id" :value="p.id" :disabled="permissionAccess?.id === p.id">
                                {{ p.name }} {{ p.route_name ? `(${p.route_name})` : '' }}
                            </option>
                        </select>
                        <p v-if="form.errors.parent_id" class="text-sm text-destructive">{{ form.errors.parent_id }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="type">Type</Label>
                        <Input id="type" v-model="form.type" placeholder="menu/action/group" />
                        <p v-if="form.errors.type" class="text-sm text-destructive">{{ form.errors.type }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="sort_order">Sort Order</Label>
                        <Input id="sort_order" v-model="form.sort_order" type="number" min="0" />
                        <p v-if="form.errors.sort_order" class="text-sm text-destructive">{{ form.errors.sort_order }}</p>
                    </div>
                    <div class="space-y-1">
                        <Label for="description">Description</Label>
                        <Input id="description" v-model="form.description" />
                        <p v-if="form.errors.description" class="text-sm text-destructive">{{ form.errors.description }}</p>
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-2">
                        <Button type="submit" :disabled="form.processing">{{ form.processing ? 'Saving...' : 'Save' }}</Button>
                        <Button type="button" variant="outline" as-child><Link href="/admin/permission-access">Cancel</Link></Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>