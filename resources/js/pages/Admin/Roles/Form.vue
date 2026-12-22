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
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type RolePayload = {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    is_super_admin: boolean;
} | null;

const props = defineProps<{ role: RolePayload }>();
const isEdit = computed(() => !!props.role?.id);

const form = useForm({
    name: props.role?.name ?? '',
    slug: props.role?.slug ?? '',
    description: props.role?.description ?? '',
    is_super_admin: props.role?.is_super_admin ?? false,
});

function makeSlug(value: string): string {
    return value
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-|-$/g, '');
}

watch(
    () => form.name,
    (name) => {
        form.slug = makeSlug(name);
    },
);

function submit() {
    if (isEdit.value && props.role) {
        form.transform((d) => ({ ...d, _method: 'put' })).post(
            `/admin/roles/${props.role.id}`,
        );
        return;
    }
    form.post('/admin/roles');
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Role' : 'Create Role'" />
    <div class="mx-auto flex w-full max-w-3xl flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ isEdit ? 'Edit Role' : 'Create Role' }}
            </h1>
            <p class="text-sm text-muted-foreground">
                Role menentukan permission access yang dimiliki user.
            </p>
        </div>

        <ErrorAlert
            v-if="form.hasErrors"
            message="Periksa kembali input form."
        />

        <Card>
            <CardHeader>
                <CardTitle>Role Details</CardTitle>
                <CardDescription
                    >Slug dibuat otomatis dari nama role dan dipakai sebagai
                    identifier internal.</CardDescription
                >
            </CardHeader>
            <CardContent>
                <form
                    class="grid gap-4 sm:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <div class="space-y-1">
                        <Label for="name">Name</Label>
                        <Input id="name" v-model="form.name" required />
                        <p
                            v-if="form.errors.name"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.name }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label for="slug">Slug</Label>
                        <Input
                            id="slug"
                            :model-value="form.slug"
                            readonly
                            aria-readonly="true"
                        />
                        <p
                            v-if="form.errors.slug"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.slug }}
                        </p>
                    </div>
                    <div class="space-y-1 sm:col-span-2">
                        <Label for="description">Description</Label>
                        <Input id="description" v-model="form.description" />
                        <p
                            v-if="form.errors.description"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.description }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 sm:col-span-2">
                        <Checkbox
                            id="is_super_admin"
                            :model-value="form.is_super_admin"
                            @update:model-value="
                                (v) => (form.is_super_admin = Boolean(v))
                            "
                        />
                        <Label for="is_super_admin"
                            >Super Admin (bypass permission check)</Label
                        >
                    </div>

                    <div class="flex items-center gap-2 sm:col-span-2">
                        <Button type="submit" :disabled="form.processing">{{
                            form.processing ? 'Saving...' : 'Save'
                        }}</Button>
                        <Button type="button" variant="outline" as-child
                            ><Link href="/admin/roles">Cancel</Link></Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
