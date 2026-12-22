<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus, Trash2 } from '@lucide/vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Product = {
    id: string;
    sku: string;
    name: string;
    price: string | number;
    stock: number;
    reserved_stock: number;
};
type OrderItem = {
    id?: string;
    product_id: string;
    quantity: number;
    unit_price?: string | number;
    product_name_snapshot?: string;
    product_sku_snapshot?: string;
};
type OrderPayload = {
    id: string;
    order_number: string;
    customer_name: string;
    customer_phone?: string | null;
    customer_email?: string | null;
    notes?: string | null;
    status: string;
    items: OrderItem[];
} | null;

const props = defineProps<{
    order: OrderPayload;
    products: Product[];
}>();

const isEdit = computed(() => !!props.order?.id);

const form = useForm({
    customer_name: props.order?.customer_name ?? '',
    customer_phone: props.order?.customer_phone ?? '',
    customer_email: props.order?.customer_email ?? '',
    notes: props.order?.notes ?? '',
    items: (props.order?.items?.length
        ? props.order.items
        : [{ product_id: '', quantity: 1 }]
    ).map((i) => ({
        product_id: i.product_id,
        quantity: Number(i.quantity || 1),
    })) as Array<{ product_id: string; quantity: number }>,
});

function productById(id: string) {
    return props.products.find((p) => p.id === id);
}

function lineUnitPrice(item: { product_id: string }) {
    const p = productById(item.product_id);
    return Number(p?.price ?? 0);
}

function lineSubtotal(item: { product_id: string; quantity: number }) {
    return lineUnitPrice(item) * Number(item.quantity || 0);
}

const grandTotal = computed(() =>
    form.items.reduce((sum, item) => sum + lineSubtotal(item), 0),
);

function money(v: number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(v ?? 0);
}

function addRow() {
    form.items.push({ product_id: '', quantity: 1 });
}

function removeRow(index: number) {
    if (form.items.length === 1) return;
    form.items.splice(index, 1);
}

function submit() {
    form.transform((data) => ({
        ...data,
        items: data.items.map((i) => ({
            product_id: i.product_id,
            quantity: Number(i.quantity),
        })),
        ...(isEdit.value ? { _method: 'put' } : {}),
    }));

    if (isEdit.value && props.order) {
        form.post(`/orders/${props.order.id}`);
        return;
    }
    form.post('/orders');
}
</script>

<template>
    <Head
        :title="
            isEdit ? `Edit ${order?.order_number ?? 'Order'}` : 'Create Order'
        "
    />
    <div class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-4 p-4">
        <div
            class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    {{ isEdit ? 'Edit Draft Order' : 'Create Order' }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    Tambah/hapus item tanpa reload. Total dihitung live, tapi
                    server akan menghitung ulang saat simpan.
                </p>
            </div>
            <Button v-if="isEdit && order" variant="outline" as-child
                ><Link :href="`/orders/${order.id}`"
                    >Back to Detail</Link
                ></Button
            >
        </div>

        <ErrorAlert
            v-if="form.hasErrors"
            message="Periksa kembali input form (stok/produk/qty)."
        />

        <form
            class="grid gap-4 xl:grid-cols-[2fr_1fr]"
            @submit.prevent="submit"
        >
            <div class="space-y-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Customer</CardTitle>
                        <CardDescription
                            >Informasi customer untuk order
                            ini.</CardDescription
                        >
                    </CardHeader>
                    <CardContent class="grid gap-4 md:grid-cols-2">
                        <div class="space-y-1 md:col-span-2">
                            <Label for="customer_name">Customer Name</Label>
                            <Input
                                id="customer_name"
                                v-model="form.customer_name"
                                required
                            />
                            <p
                                v-if="form.errors.customer_name"
                                class="text-sm text-destructive"
                            >
                                {{ form.errors.customer_name }}
                            </p>
                        </div>
                        <div class="space-y-1">
                            <Label for="customer_phone">Phone</Label>
                            <Input
                                id="customer_phone"
                                v-model="form.customer_phone"
                            />
                            <p
                                v-if="form.errors.customer_phone"
                                class="text-sm text-destructive"
                            >
                                {{ form.errors.customer_phone }}
                            </p>
                        </div>
                        <div class="space-y-1">
                            <Label for="customer_email">Email</Label>
                            <Input
                                id="customer_email"
                                v-model="form.customer_email"
                                type="email"
                            />
                            <p
                                v-if="form.errors.customer_email"
                                class="text-sm text-destructive"
                            >
                                {{ form.errors.customer_email }}
                            </p>
                        </div>
                        <div class="space-y-1 md:col-span-2">
                            <Label for="notes">Notes</Label>
                            <Input
                                id="notes"
                                v-model="form.notes"
                                placeholder="Catatan order (opsional)"
                            />
                            <p
                                v-if="form.errors.notes"
                                class="text-sm text-destructive"
                            >
                                {{ form.errors.notes }}
                            </p>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader
                        class="flex flex-row items-start justify-between gap-3"
                    >
                        <div>
                            <CardTitle>Order Items</CardTitle>
                            <CardDescription
                                >Pilih produk dan qty. Harga diambil dari master
                                produk (live preview).</CardDescription
                            >
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            @click="addRow"
                            ><Plus class="mr-1 size-4" />Add Item</Button
                        >
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <p
                            v-if="form.errors.items"
                            class="text-sm text-destructive"
                        >
                            {{ form.errors.items }}
                        </p>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm">
                                <thead>
                                    <tr
                                        class="border-b text-left text-muted-foreground"
                                    >
                                        <th class="py-2 pr-2 font-medium">
                                            Product
                                        </th>
                                        <th class="w-28 py-2 pr-2 font-medium">
                                            Qty
                                        </th>
                                        <th
                                            class="w-36 py-2 pr-2 text-right font-medium"
                                        >
                                            Unit Price
                                        </th>
                                        <th
                                            class="w-36 py-2 pr-2 text-right font-medium"
                                        >
                                            Subtotal
                                        </th>
                                        <th
                                            class="w-20 py-2 text-right font-medium"
                                        >
                                            Action
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(item, index) in form.items"
                                        :key="index"
                                        class="border-b align-top last:border-0"
                                    >
                                        <td class="py-2 pr-2">
                                            <select
                                                v-model="item.product_id"
                                                class="h-9 w-full min-w-56 rounded-md border border-input bg-background px-3 text-sm"
                                                required
                                            >
                                                <option value="" disabled>
                                                    Select product
                                                </option>
                                                <option
                                                    v-for="p in products"
                                                    :key="p.id"
                                                    :value="p.id"
                                                >
                                                    {{ p.sku }} -
                                                    {{ p.name }} (avail
                                                    {{
                                                        p.stock -
                                                        p.reserved_stock
                                                    }})
                                                </option>
                                            </select>
                                            <p
                                                v-if="
                                                    (form.errors as any)[
                                                        `items.${index}.product_id`
                                                    ]
                                                "
                                                class="mt-1 text-xs text-destructive"
                                            >
                                                {{
                                                    (form.errors as any)[
                                                        `items.${index}.product_id`
                                                    ]
                                                }}
                                            </p>
                                        </td>
                                        <td class="py-2 pr-2">
                                            <Input
                                                v-model.number="item.quantity"
                                                type="number"
                                                min="1"
                                                required
                                            />
                                            <p
                                                v-if="
                                                    (form.errors as any)[
                                                        `items.${index}.quantity`
                                                    ]
                                                "
                                                class="mt-1 text-xs text-destructive"
                                            >
                                                {{
                                                    (form.errors as any)[
                                                        `items.${index}.quantity`
                                                    ]
                                                }}
                                            </p>
                                        </td>
                                        <td
                                            class="py-2 pr-2 text-right tabular-nums"
                                        >
                                            {{ money(lineUnitPrice(item)) }}
                                        </td>
                                        <td
                                            class="py-2 pr-2 text-right font-medium tabular-nums"
                                        >
                                            {{ money(lineSubtotal(item)) }}
                                        </td>
                                        <td class="py-2 text-right">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                :disabled="
                                                    form.items.length === 1
                                                "
                                                @click="removeRow(index)"
                                            >
                                                <Trash2
                                                    class="size-4 text-destructive"
                                                />
                                            </Button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <div class="space-y-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Summary</CardTitle>
                        <CardDescription
                            >Preview total (server tetap source of
                            truth).</CardDescription
                        >
                    </CardHeader>
                    <CardContent class="space-y-3">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-muted-foreground">Items</span>
                            <span class="font-medium">{{
                                form.items.length
                            }}</span>
                        </div>
                        <div
                            class="flex items-center justify-between border-t pt-3"
                        >
                            <span class="font-medium">Grand Total</span>
                            <span class="text-xl font-bold tabular-nums">{{
                                money(grandTotal)
                            }}</span>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            Saat confirm, sistem akan cek stok available dan
                            reserve atomically (anti overselling).
                        </p>
                        <div class="flex flex-col gap-2 pt-2">
                            <Button type="submit" :disabled="form.processing">{{
                                form.processing
                                    ? 'Saving...'
                                    : isEdit
                                      ? 'Update Draft'
                                      : 'Create Draft'
                            }}</Button>
                            <Button type="button" variant="outline" as-child
                                ><Link href="/orders">Cancel</Link></Button
                            >
                        </div>
                    </CardContent>
                </Card>
            </div>
        </form>
    </div>
</template>
