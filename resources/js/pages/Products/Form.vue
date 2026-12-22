<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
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

type ProductPayload = {
    id: string;
    sku: string;
    name: string;
    category: string;
    price: string | number;
    stock?: number;
    minimum_stock: number;
    image_path?: string | null;
    is_active: boolean;
} | null;

const props = defineProps<{ product: ProductPayload }>();
const isEdit = computed(() => !!props.product?.id);

const form = useForm({
    sku: props.product?.sku ?? '',
    name: props.product?.name ?? '',
    category: props.product?.category ?? '',
    price: props.product?.price ?? 0,
    stock: props.product?.stock ?? 0,
    minimum_stock: props.product?.minimum_stock ?? 0,
    is_active: props.product?.is_active ?? true,
    image: null as File | null,
});

const previewUrl = ref<string | null>(null);
const existingImageUrl = computed(() =>
    props.product?.image_path ? `/storage/${props.product.image_path}` : null,
);

function onImageChange(e: Event) {
    const file = (e.target as HTMLInputElement).files?.[0] ?? null;
    form.image = file;
    if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
    previewUrl.value = file ? URL.createObjectURL(file) : null;
}

function submit() {
    if (isEdit.value && props.product) {
        form.transform((data) => {
            const payload: Record<string, unknown> = {
                ...data,
                _method: 'put',
            };
            delete payload.stock; // prohibited on update; stock changes via Stock In
            return payload;
        });
        // force multipart for file upload
        form.post(`/products/${props.product.id}`, { forceFormData: true });
        return;
    }
    form.post('/products', { forceFormData: true });
}
</script>

<template>
    <Head :title="isEdit ? 'Edit Product' : 'Create Product'" />
    <div class="mx-auto flex w-full max-w-4xl flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ isEdit ? 'Edit Product' : 'Create Product' }}
            </h1>
            <p class="text-sm text-muted-foreground">
                Harga disimpan sebagai snapshot saat order dibuat. Stok hanya
                bertambah via Stock In.
            </p>
        </div>

        <ErrorAlert
            v-if="form.hasErrors"
            message="Periksa kembali input form."
        />

        <Card>
            <CardHeader>
                <CardTitle>Product Details</CardTitle>
                <CardDescription>{{
                    isEdit
                        ? 'Field stock tidak bisa diubah saat edit (gunakan Stock In).'
                        : 'Stock awal opsional; jika diisi akan dicatat sebagai stock movement IN.'
                }}</CardDescription>
            </CardHeader>
            <CardContent>
                <form
                    class="grid gap-4 md:grid-cols-2"
                    @submit.prevent="submit"
                >
                    <div class="space-y-1">
                        <Label for="sku">SKU</Label>
                        <Input id="sku" v-model="form.sku" required />
                        <p
                            v-if="form.errors.sku"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.sku }}
                        </p>
                    </div>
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
                        <Label for="category">Category</Label>
                        <Input id="category" v-model="form.category" required />
                        <p
                            v-if="form.errors.category"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.category }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label for="price">Price</Label>
                        <Input
                            id="price"
                            v-model="form.price"
                            type="number"
                            min="0"
                            step="0.01"
                            required
                        />
                        <p
                            v-if="form.errors.price"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.price }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label for="stock"
                            >Stock
                            {{
                                isEdit ? '(locked)' : '(initial, optional)'
                            }}</Label
                        >
                        <Input
                            id="stock"
                            v-model.number="form.stock"
                            type="number"
                            min="0"
                            :disabled="isEdit"
                        />
                        <p
                            v-if="form.errors.stock"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.stock }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label for="minimum_stock">Minimum Stock</Label>
                        <Input
                            id="minimum_stock"
                            v-model.number="form.minimum_stock"
                            type="number"
                            min="0"
                        />
                        <p
                            v-if="form.errors.minimum_stock"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.minimum_stock }}
                        </p>
                    </div>

                    <div class="space-y-1 md:col-span-2">
                        <Label for="image">Image</Label>
                        <Input
                            id="image"
                            type="file"
                            accept="image/*"
                            @change="onImageChange"
                        />
                        <p
                            v-if="form.errors.image"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.image }}
                        </p>
                        <div v-if="previewUrl || existingImageUrl" class="mt-2">
                            <p class="mb-2 text-xs text-muted-foreground">
                                Preview:
                            </p>
                            <img
                                :src="previewUrl || existingImageUrl || ''"
                                alt="Product preview"
                                class="h-40 w-40 rounded-lg border object-cover"
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-2 md:col-span-2">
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

                    <div class="flex items-center gap-2 md:col-span-2">
                        <Button type="submit" :disabled="form.processing">{{
                            form.processing ? 'Saving...' : 'Save'
                        }}</Button>
                        <Button type="button" variant="outline" as-child
                            ><Link href="/products">Cancel</Link></Button
                        >
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>
</template>
