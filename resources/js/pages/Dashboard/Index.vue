<script setup lang="ts">
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { DollarSign, Package, ShoppingCart, TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';

type Summary = {
    today_sales: number;
    total_orders: number;
    orders_by_status: Record<string, number>;
    low_stock_products: Array<{
        id: string;
        sku: string;
        name: string;
        available_stock: number;
        minimum_stock: number;
    }>;
    top_products_this_month: Array<{
        product_id: string;
        name: string;
        sku: string;
        total_sold: number;
    }>;
    recent_exports: Array<{
        id: string;
        type: string;
        format: string;
        status: string;
        file_path: string | null;
        created_at: string | null;
        completed_at: string | null;
    }>;
};

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

const props = defineProps<{ summary: Summary }>();
const page = usePage();
const flashError = computed(
    () => (page.props.flash as any)?.error as string | null,
);

const exportForm = useForm({
    format: 'csv',
    from: '',
    to: '',
});

function submitExport() {
    exportForm.post('/reports/orders/export', {
        preserveScroll: true,
        onSuccess: () => exportForm.reset('from', 'to'),
    });
}

function downloadExport(id: string) {
    window.location.href = `/reports/orders/export/${id}/download`;
}

function refresh() {
    router.reload({ only: ['summary'] });
}

const statusEntries = computed(() =>
    Object.entries(props.summary.orders_by_status ?? {}),
);
const money = (n: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(n ?? 0);
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Dashboard</h1>
                <p class="text-sm text-muted-foreground">
                    Ringkasan penjualan, stok, dan order hari ini.
                </p>
            </div>
            <Button variant="outline" @click="refresh">Refresh</Button>
        </div>

        <ErrorAlert v-if="flashError" :message="flashError" />

        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle class="text-sm font-medium"
                        >Today Sales</CardTitle
                    >
                    <DollarSign class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ money(summary.today_sales) }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Total omzet order fulfilled hari ini
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle class="text-sm font-medium"
                        >Total Orders</CardTitle
                    >
                    <ShoppingCart class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ summary.total_orders }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Semua order yang tercatat
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle class="text-sm font-medium">Low Stock</CardTitle>
                    <TriangleAlert class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-bold">
                        {{ summary.low_stock_products.length }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Produk di bawah / sama dengan minimum
                    </p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader
                    class="flex flex-row items-center justify-between space-y-0 pb-2"
                >
                    <CardTitle class="text-sm font-medium"
                        >Top Product (Month)</CardTitle
                    >
                    <Package class="size-4 text-muted-foreground" />
                </CardHeader>
                <CardContent>
                    <div class="truncate text-lg font-bold">
                        {{ summary.top_products_this_month[0]?.name ?? '-' }}
                    </div>
                    <p class="text-xs text-muted-foreground">
                        Terjual:
                        {{
                            summary.top_products_this_month[0]?.total_sold ?? 0
                        }}
                    </p>
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 xl:grid-cols-3">
            <Card class="xl:col-span-1">
                <CardHeader>
                    <CardTitle>Orders by Status</CardTitle>
                    <CardDescription
                        >Distribusi status order saat ini.</CardDescription
                    >
                </CardHeader>
                <CardContent class="space-y-3">
                    <div v-if="statusEntries.length" class="space-y-2">
                        <div
                            v-for="[status, count] in statusEntries"
                            :key="status"
                            class="flex items-center justify-between rounded-md border px-3 py-2"
                        >
                            <StatusBadge :status="status" />
                            <span class="text-sm font-semibold">{{
                                count
                            }}</span>
                        </div>
                    </div>
                    <EmptyState
                        v-else
                        title="Belum ada order"
                        description="Status order akan muncul di sini."
                    />
                </CardContent>
            </Card>

            <Card class="xl:col-span-2">
                <CardHeader>
                    <CardTitle>Low Stock Products</CardTitle>
                    <CardDescription
                        >Produk yang perlu restock.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <div
                        v-if="summary.low_stock_products.length"
                        class="overflow-x-auto"
                    >
                        <table class="w-full text-sm">
                            <thead>
                                <tr
                                    class="border-b text-left text-muted-foreground"
                                >
                                    <th class="py-2 pr-4 font-medium">SKU</th>
                                    <th class="py-2 pr-4 font-medium">
                                        Product
                                    </th>
                                    <th
                                        class="py-2 pr-4 text-right font-medium"
                                    >
                                        Available
                                    </th>
                                    <th class="py-2 text-right font-medium">
                                        Minimum
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="p in summary.low_stock_products"
                                    :key="p.id"
                                    class="border-b last:border-0"
                                >
                                    <td class="py-2 pr-4 font-mono text-xs">
                                        {{ p.sku }}
                                    </td>
                                    <td class="py-2 pr-4">{{ p.name }}</td>
                                    <td
                                        class="py-2 pr-4 text-right font-semibold text-destructive"
                                    >
                                        {{ p.available_stock }}
                                    </td>
                                    <td class="py-2 text-right">
                                        {{ p.minimum_stock }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState
                        v-else
                        title="Stok aman"
                        description="Tidak ada produk di bawah minimum stok."
                    />
                </CardContent>
            </Card>
        </div>

        <div class="grid gap-4 xl:grid-cols-2">
            <Card>
                <CardHeader>
                    <CardTitle>Top 5 Products (This Month)</CardTitle>
                    <CardDescription
                        >Berdasarkan total qty terjual pada order
                        fulfilled.</CardDescription
                    >
                </CardHeader>
                <CardContent>
                    <div
                        v-if="summary.top_products_this_month.length"
                        class="overflow-x-auto"
                    >
                        <table class="w-full text-sm">
                            <thead>
                                <tr
                                    class="border-b text-left text-muted-foreground"
                                >
                                    <th class="py-2 pr-4 font-medium">SKU</th>
                                    <th class="py-2 pr-4 font-medium">
                                        Product
                                    </th>
                                    <th class="py-2 text-right font-medium">
                                        Sold
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="p in summary.top_products_this_month"
                                    :key="p.product_id"
                                    class="border-b last:border-0"
                                >
                                    <td class="py-2 pr-4 font-mono text-xs">
                                        {{ p.sku }}
                                    </td>
                                    <td class="py-2 pr-4">{{ p.name }}</td>
                                    <td class="py-2 text-right font-semibold">
                                        {{ p.total_sold }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState
                        v-else
                        title="Belum ada penjualan"
                        description="Top produk akan tampil setelah ada order fulfilled."
                    />
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Export Orders</CardTitle>
                    <CardDescription
                        >Queue export CSV/XLSX dan unduh saat
                        selesai.</CardDescription
                    >
                </CardHeader>
                <CardContent class="space-y-4">
                    <form
                        class="grid gap-3 sm:grid-cols-4"
                        @submit.prevent="submitExport"
                    >
                        <div class="space-y-1">
                            <Label for="format">Format</Label>
                            <select
                                id="format"
                                v-model="exportForm.format"
                                class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            >
                                <option value="csv">CSV</option>
                                <option value="xlsx">XLSX</option>
                            </select>
                        </div>
                        <div class="space-y-1">
                            <Label for="from">From</Label>
                            <Input
                                id="from"
                                v-model="exportForm.from"
                                type="date"
                            />
                        </div>
                        <div class="space-y-1">
                            <Label for="to">To</Label>
                            <Input
                                id="to"
                                v-model="exportForm.to"
                                type="date"
                            />
                        </div>
                        <div class="flex items-end">
                            <Button
                                type="submit"
                                class="w-full"
                                :disabled="exportForm.processing"
                            >
                                {{
                                    exportForm.processing
                                        ? 'Queueing...'
                                        : 'Queue Export'
                                }}
                            </Button>
                        </div>
                    </form>
                    <p
                        v-if="
                            exportForm.errors.format ||
                            exportForm.errors.from ||
                            exportForm.errors.to
                        "
                        class="text-sm text-destructive"
                    >
                        {{
                            exportForm.errors.format ||
                            exportForm.errors.from ||
                            exportForm.errors.to
                        }}
                    </p>

                    <div
                        v-if="summary.recent_exports.length"
                        class="overflow-x-auto"
                    >
                        <table class="w-full text-sm">
                            <thead>
                                <tr
                                    class="border-b text-left text-muted-foreground"
                                >
                                    <th class="py-2 pr-3 font-medium">Type</th>
                                    <th class="py-2 pr-3 font-medium">
                                        Format
                                    </th>
                                    <th class="py-2 pr-3 font-medium">
                                        Status
                                    </th>
                                    <th class="py-2 pr-3 font-medium">
                                        Created
                                    </th>
                                    <th class="py-2 text-right font-medium">
                                        Action
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="log in summary.recent_exports"
                                    :key="log.id"
                                    class="border-b last:border-0"
                                >
                                    <td class="py-2 pr-3">{{ log.type }}</td>
                                    <td class="py-2 pr-3 uppercase">
                                        {{ log.format }}
                                    </td>
                                    <td class="py-2 pr-3">
                                        <StatusBadge :status="log.status" />
                                    </td>
                                    <td
                                        class="py-2 pr-3 text-xs text-muted-foreground"
                                    >
                                        {{
                                            log.created_at
                                                ? new Date(
                                                      log.created_at,
                                                  ).toLocaleString()
                                                : '-'
                                        }}
                                    </td>
                                    <td class="py-2 text-right">
                                        <Button
                                            v-if="log.status === 'completed'"
                                            size="sm"
                                            variant="outline"
                                            @click="downloadExport(log.id)"
                                            >Download</Button
                                        >
                                        <span
                                            v-else
                                            class="text-xs text-muted-foreground"
                                            >-</span
                                        >
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <EmptyState
                        v-else
                        title="Belum ada export"
                        description="Export yang kamu queue akan muncul di sini."
                    />
                </CardContent>
            </Card>
        </div>
    </div>
</template>
