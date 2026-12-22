<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CheckCircle2,
    PackageCheck,
    Pencil,
    XCircle,
} from '@lucide/vue';
import { computed } from 'vue';
import ErrorAlert from '@/components/ErrorAlert.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type OrderItem = {
    id: string;
    product_id: string;
    product_sku_snapshot: string;
    product_name_snapshot: string;
    unit_price: string | number;
    quantity: number;
    subtotal: string | number;
    product?: { id: string; sku: string; name: string } | null;
};
type Order = {
    id: string;
    order_number: string;
    customer_name: string;
    customer_phone?: string | null;
    customer_email?: string | null;
    status: string;
    subtotal: string | number;
    grand_total: string | number;
    notes?: string | null;
    confirmed_at?: string | null;
    fulfilled_at?: string | null;
    cancelled_at?: string | null;
    created_at?: string | null;
    user?: { id: string; name: string; email?: string } | null;
    items: OrderItem[];
};

const props = defineProps<{ order: Order }>();
const page = usePage();
const flashError = computed(
    () => (page.props.flash as any)?.error as string | null,
);
const auth = computed(() => page.props.auth as any);
const roleSlug = computed(() => auth.value?.user?.role?.slug ?? null);
const isSuperAdmin = computed(() => Boolean(auth.value?.user?.is_super_admin));
const isOwner = computed(
    () =>
        String(auth.value?.user?.id ?? '') ===
        String(props.order.user?.id ?? ''),
);
const status = computed(() => props.order.status);

const canEdit = computed(
    () =>
        status.value === 'draft' &&
        (isSuperAdmin.value || (roleSlug.value === 'sales' && isOwner.value)),
);
const canConfirm = computed(
    () =>
        status.value === 'draft' &&
        (isSuperAdmin.value || (roleSlug.value === 'sales' && isOwner.value)),
);
const canCancel = computed(
    () =>
        ['draft', 'confirmed'].includes(status.value) &&
        (isSuperAdmin.value || (roleSlug.value === 'sales' && isOwner.value)),
);
const canFulfil = computed(
    () =>
        status.value === 'confirmed' &&
        (isSuperAdmin.value || roleSlug.value === 'warehouse'),
);

function money(v: string | number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(v ?? 0));
}
function dt(v?: string | null) {
    return v ? new Date(v).toLocaleString() : '-';
}

function postAction(action: 'confirm' | 'cancel' | 'fulfil') {
    const label =
        action === 'confirm'
            ? 'Confirm this order? (stok akan di-reserve)'
            : action === 'fulfil'
              ? 'Fulfil this order? (stok akan dikurangi)'
              : 'Cancel this order?';
    if (!confirm(label)) return;
    router.post(
        `/orders/${props.order.id}/${action}`,
        {},
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head :title="`Order ${order.order_number}`" />
    <div class="mx-auto flex w-full max-w-6xl flex-1 flex-col gap-4 p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"
        >
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <Button variant="ghost" size="sm" as-child class="-ml-2"
                        ><Link href="/orders"
                            ><ArrowLeft class="mr-1 size-4" />Orders</Link
                        ></Button
                    >
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ order.order_number }}
                    </h1>
                    <StatusBadge :status="order.status" />
                </div>
                <p class="text-sm text-muted-foreground">
                    Created {{ dt(order.created_at) }} by
                    {{ order.user?.name ?? '-' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <Button v-if="canEdit" variant="outline" as-child
                    ><Link :href="`/orders/${order.id}/edit`"
                        ><Pencil class="mr-1 size-4" />Edit Draft</Link
                    ></Button
                >
                <Button v-if="canConfirm" @click="postAction('confirm')"
                    ><CheckCircle2 class="mr-1 size-4" />Confirm</Button
                >
                <Button v-if="canFulfil" @click="postAction('fulfil')"
                    ><PackageCheck class="mr-1 size-4" />Fulfil</Button
                >
                <Button
                    v-if="canCancel"
                    variant="destructive"
                    @click="postAction('cancel')"
                    ><XCircle class="mr-1 size-4" />Cancel</Button
                >
            </div>
        </div>

        <ErrorAlert
            v-if="flashError"
            title="Action failed"
            :message="flashError"
        />

        <div class="grid gap-4 lg:grid-cols-[2fr_1fr]">
            <Card>
                <CardHeader>
                    <CardTitle>Items (Snapshot)</CardTitle>
                    <CardDescription
                        >Harga/nama/SKU di bawah adalah snapshot saat order
                        disimpan.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr
                                    class="border-b text-left text-muted-foreground"
                                >
                                    <th class="py-2 pr-3 font-medium">SKU</th>
                                    <th class="py-2 pr-3 font-medium">
                                        Product
                                    </th>
                                    <th
                                        class="py-2 pr-3 text-right font-medium"
                                    >
                                        Unit Price
                                    </th>
                                    <th
                                        class="py-2 pr-3 text-right font-medium"
                                    >
                                        Qty
                                    </th>
                                    <th class="py-2 text-right font-medium">
                                        Subtotal
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="item in order.items"
                                    :key="item.id"
                                    class="border-b last:border-0"
                                >
                                    <td class="py-2 pr-3 font-mono text-xs">
                                        {{ item.product_sku_snapshot }}
                                    </td>
                                    <td class="py-2 pr-3">
                                        <div>
                                            {{ item.product_name_snapshot }}
                                        </div>
                                        <div
                                            v-if="
                                                item.product?.name &&
                                                item.product.name !==
                                                    item.product_name_snapshot
                                            "
                                            class="text-xs text-muted-foreground"
                                        >
                                            Current: {{ item.product.name }}
                                        </div>
                                    </td>
                                    <td
                                        class="py-2 pr-3 text-right tabular-nums"
                                    >
                                        {{ money(item.unit_price) }}
                                    </td>
                                    <td
                                        class="py-2 pr-3 text-right tabular-nums"
                                    >
                                        {{ item.quantity }}
                                    </td>
                                    <td
                                        class="py-2 text-right font-medium tabular-nums"
                                    >
                                        {{ money(item.subtotal) }}
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="border-t">
                                    <td
                                        colspan="4"
                                        class="py-3 pr-3 text-right font-medium"
                                    >
                                        Subtotal
                                    </td>
                                    <td
                                        class="py-3 text-right font-medium tabular-nums"
                                    >
                                        {{ money(order.subtotal) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td
                                        colspan="4"
                                        class="py-1 pr-3 text-right text-base font-semibold"
                                    >
                                        Grand Total
                                    </td>
                                    <td
                                        class="py-1 text-right text-base font-bold tabular-nums"
                                    >
                                        {{ money(order.grand_total) }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <div class="space-y-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Customer</CardTitle>
                    </CardHeader>
                    <CardContent class="space-y-2 text-sm">
                        <div>
                            <div class="text-muted-foreground">Name</div>
                            <div class="font-medium">
                                {{ order.customer_name }}
                            </div>
                        </div>
                        <div>
                            <div class="text-muted-foreground">Phone</div>
                            <div>{{ order.customer_phone || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-muted-foreground">Email</div>
                            <div>{{ order.customer_email || '-' }}</div>
                        </div>
                        <div>
                            <div class="text-muted-foreground">Notes</div>
                            <div class="whitespace-pre-line">
                                {{ order.notes || '-' }}
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Status Timeline</CardTitle>
                        <CardDescription
                            >Jejak perubahan status order.</CardDescription
                        >
                    </CardHeader>
                    <CardContent>
                        <ol class="space-y-3 text-sm">
                            <li class="flex items-start gap-3">
                                <span
                                    class="mt-1 size-2 rounded-full bg-primary"
                                />
                                <div>
                                    <div class="font-medium">
                                        Draft / Created
                                    </div>
                                    <div class="text-muted-foreground">
                                        {{ dt(order.created_at) }}
                                    </div>
                                </div>
                            </li>
                            <li
                                class="flex items-start gap-3"
                                :class="order.confirmed_at ? '' : 'opacity-50'"
                            >
                                <span
                                    class="mt-1 size-2 rounded-full"
                                    :class="
                                        order.confirmed_at
                                            ? 'bg-primary'
                                            : 'bg-muted-foreground/40'
                                    "
                                />
                                <div>
                                    <div class="font-medium">
                                        Confirmed (stock reserved)
                                    </div>
                                    <div class="text-muted-foreground">
                                        {{ dt(order.confirmed_at) }}
                                    </div>
                                </div>
                            </li>
                            <li
                                class="flex items-start gap-3"
                                :class="order.fulfilled_at ? '' : 'opacity-50'"
                            >
                                <span
                                    class="mt-1 size-2 rounded-full"
                                    :class="
                                        order.fulfilled_at
                                            ? 'bg-primary'
                                            : 'bg-muted-foreground/40'
                                    "
                                />
                                <div>
                                    <div class="font-medium">
                                        Fulfilled (stock out)
                                    </div>
                                    <div class="text-muted-foreground">
                                        {{ dt(order.fulfilled_at) }}
                                    </div>
                                </div>
                            </li>
                            <li
                                class="flex items-start gap-3"
                                :class="order.cancelled_at ? '' : 'opacity-50'"
                            >
                                <span
                                    class="mt-1 size-2 rounded-full"
                                    :class="
                                        order.cancelled_at
                                            ? 'bg-destructive'
                                            : 'bg-muted-foreground/40'
                                    "
                                />
                                <div>
                                    <div class="font-medium">Cancelled</div>
                                    <div class="text-muted-foreground">
                                        {{ dt(order.cancelled_at) }}
                                    </div>
                                </div>
                            </li>
                        </ol>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
