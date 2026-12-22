<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Eye, Plus } from '@lucide/vue';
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
import { Label } from '@/components/ui/label';

type OrderRow = {
    id: string;
    order_number: string;
    customer_name: string;
    status: string;
    grand_total: string | number;
    created_at?: string | null;
    user?: { id: string; name: string } | null;
};
type Paginated<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    orders: Paginated<OrderRow>;
    filters: {
        search?: string | null;
        status?: string | null;
        date_from?: string | null;
        date_to?: string | null;
    };
}>();

const search = ref(props.filters.search ?? '');
const status = ref(props.filters.status ?? '');
const dateFrom = ref(props.filters.date_from ?? '');
const dateTo = ref(props.filters.date_to ?? '');

function applyFilters() {
    router.get(
        '/orders',
        {
            search: search.value || undefined,
            status: status.value || undefined,
            date_from: dateFrom.value || undefined,
            date_to: dateTo.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

let timer: number | undefined;
watch(search, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(applyFilters, 350);
});
watch([status, dateFrom, dateTo], applyFilters);

function money(v: string | number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(v ?? 0));
}
</script>

<template>
    <Head title="Orders" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Orders</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola order draft/confirmed/fulfilled/cancelled.
                </p>
            </div>
            <Button as-child
                ><Link href="/orders/create"
                    ><Plus class="mr-2 size-4" />Create Order</Link
                ></Button
            >
        </div>

        <Card>
            <CardHeader class="gap-4">
                <div>
                    <CardTitle>Order List</CardTitle>
                    <CardDescription
                        >Filter status dan tanggal, cari order number /
                        customer.</CardDescription
                    >
                </div>
                <div class="grid gap-3 md:grid-cols-4">
                    <div class="space-y-1 md:col-span-2">
                        <Label for="search">Search</Label>
                        <Input
                            id="search"
                            v-model="search"
                            placeholder="Order no / customer..."
                        />
                    </div>
                    <div class="space-y-1">
                        <Label for="status">Status</Label>
                        <select
                            id="status"
                            v-model="status"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">All</option>
                            <option value="draft">Draft</option>
                            <option value="confirmed">Confirmed</option>
                            <option value="fulfilled">Fulfilled</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <div class="space-y-1">
                            <Label for="from">From</Label>
                            <Input id="from" v-model="dateFrom" type="date" />
                        </div>
                        <div class="space-y-1">
                            <Label for="to">To</Label>
                            <Input id="to" v-model="dateTo" type="date" />
                        </div>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="space-y-4">
                <div v-if="orders.data.length" class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b text-left text-muted-foreground"
                            >
                                <th class="py-2 pr-3 font-medium">Order #</th>
                                <th class="py-2 pr-3 font-medium">Customer</th>
                                <th class="py-2 pr-3 font-medium">Status</th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    Grand Total
                                </th>
                                <th class="py-2 pr-3 font-medium">Created</th>
                                <th class="py-2 text-right font-medium">
                                    Action
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="order in orders.data"
                                :key="order.id"
                                class="border-b last:border-0"
                            >
                                <td class="py-2 pr-3 font-mono text-xs">
                                    {{ order.order_number }}
                                </td>
                                <td class="py-2 pr-3">
                                    <div class="font-medium">
                                        {{ order.customer_name }}
                                    </div>
                                    <div class="text-xs text-muted-foreground">
                                        {{ order.user?.name ?? '-' }}
                                    </div>
                                </td>
                                <td class="py-2 pr-3">
                                    <StatusBadge :status="order.status" />
                                </td>
                                <td class="py-2 pr-3 text-right font-semibold">
                                    {{ money(order.grand_total) }}
                                </td>
                                <td
                                    class="py-2 pr-3 text-xs text-muted-foreground"
                                >
                                    {{
                                        order.created_at
                                            ? new Date(
                                                  order.created_at,
                                              ).toLocaleString()
                                            : '-'
                                    }}
                                </td>
                                <td class="py-2 text-right">
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        as-child
                                    >
                                        <Link :href="`/orders/${order.id}`"
                                            ><Eye
                                                class="mr-1 size-3.5"
                                            />Detail</Link
                                        >
                                    </Button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="No orders found"
                    description="Buat order baru atau ubah filter."
                />
                <Pagination :links="orders.links" />
            </CardContent>
        </Card>
    </div>
</template>
