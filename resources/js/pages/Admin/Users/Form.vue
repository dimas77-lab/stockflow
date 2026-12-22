<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import ErrorAlert from '@/components/ErrorAlert.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Role = { id: string; name: string; slug: string; is_super_admin: boolean };
type UserPayload = {
    id: string;
    name: string;
    email: string;
    is_active: boolean;
    roles_id?: string | null;
    role?: Role | null;
} | null;

const props = defineProps<{
    user: UserPayload;
    roles: Role[];
}>();

const isEdit = computed(() => !!props.user?.id);

const form = useForm({
    name: props.user?.name ?? '',
    email: props.user?.email ?? '',
    password: '',
    password_confirmation: '',
    roles_id: props.user?.roles_id ?? props.user?.role?.id ?? '',
    is_active: props.user?.is_active ?? true,
});

function submit() {
    if (isEdit.value && props.user) {
        form.transform((data) => {
            const payload: Record<string, unknown> = {
                ...data,
                _method: 'put',
            };
            if (!payload.password) {
                delete payload.password;
                delete payload.password_confirmation;
            }
            return payload;
        }).post(`/admin/users/${props.user.id}`);
        return;
    }
    form.post('/admin/users');
}
</script>

<template>
    <Head :title="isEdit ? 'Edit User' : 'Create User'" />
    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ isEdit ? 'Edit User' : 'Create User' }}
            </h1>
            <p class="text-sm text-muted-foreground">
                Isi data user dan assign role.
            </p>
        </div>

        <ErrorAlert
            v-if="form.hasErrors"
            message="Periksa kembali input form."
        />

        <Card>
            <CardHeader>
                <CardTitle>User Details</CardTitle>
                <CardDescription
                    >Password kosong saat edit berarti tidak
                    diubah.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <form
                    class="grid gap-4 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <div class="space-y-1 sm:col-span-2">
                        <Label for="name">Name</Label>
                        <Input id="name" v-model="form.name" required />
                        <p
                            v-if="form.errors.name"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            v-model="form.email"
                            type="email"
                            required
                        />
                        <p
                            v-if="form.errors.email"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.email }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label for="password">Password</Label>
                        <Input
                            id="password"
                            v-model="form.password"
                            type="password"
                            :required="!isEdit"
                        />
                        <p
                            v-if="form.errors.password"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.password }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label for="password_confirmation"
                            >Confirm Password</Label
                        >
                        <Input
                            id="password_confirmation"
                            v-model="form.password_confirmation"
                            type="password"
                            :required="!isEdit && !!form.password"
                        />
                    </div>
                    <div class="space-y-1">
                        <Label for="roles_id">Role</Label>
                        <select
                            id="roles_id"
                            v-model="form.roles_id"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">No role</option>
                            <option
                                v-for="role in roles"
                                :key="role.id"
                                :value="role.id"
                            >
                                {{ role.name
                                }}{{
                                    role.is_super_admin ? ' (Super Admin)' : ''
                                }}
                            </option>
                        </select>
                        <p
                            v-if="form.errors.roles_id"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.roles_id }}
                        </p>
                    </div>
                    <div class="flex items-end gap-2 pb-2">
                        <Checkbox
                            id="is_active"
                            :model-value="form.is_active"
                            @update:model-value="
                                (v) => (form.is_active = Boolean(v))
                            "
                        />
                        <Label for="is_active">Active</Label>
                        <p
                            v-if="form.errors.is_active"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.is_active }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-2">
                        <Button type="submit" :disabled="form.processing">{{
                            form.processing ? 'Saving...' : 'Save'
                        }}</Button>
                        <Button type="button" variant="outline" as-child
                            ><Link href="/admin/users">Cancel</Link></Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
