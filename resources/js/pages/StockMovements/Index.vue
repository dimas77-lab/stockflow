<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ref, watch } from 'vue';
import EmptyState from '@/components/EmptyState.vue';
import Pagination from '@/components/Pagination.vue';
import StatusBadge from '@/components/StatusBadge.vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Product = { id: string; sku: string; name: string };
type User = { id: string; name: string };
type Movement = {
    id: string;
    type: string;
    quantity: number;
    stock_before: number;
    stock_after: number;
    reference?: string | null;
    notes?: string | null;
    created_at?: string | null;
    product?: Product | null;
    creator?: User | null;
};
type Paginated<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    stockMovements: Paginated<Movement>;
    filters: {
        search?: string | null;
        product_id?: string | null;
        type?: string | null;
    };
}>();

const search = ref(props.filters.search ?? '');
const type = ref(props.filters.type ?? '');

function applyFilters() {
    router.get(
        '/stock-movements',
        {
            search: search.value || undefined,
            type: type.value || undefined,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

let timer: number | undefined;
watch(search, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(applyFilters, 350);
});
watch(type, applyFilters);
</script>

<template>
    <Head title="Stock Movements" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                Stock Movements
            </h1>
            <p class="text-sm text-muted-foreground">
                Riwayat keluar/masuk stok (audit trail).
            </p>
        </div>

        <Card>
            <CardHeader
                class="gap-3 sm:flex-row sm:items-end sm:justify-between"
            >
                <div>
                    <CardTitle>Movement Log</CardTitle>
                    <CardDescription
                        >Filter by type dan cari
                        product/reference/notes.</CardDescription
                    >
                </div>
                <div class="grid w-full gap-3 sm:w-auto sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label for="search">Search</Label>
                        <Input
                            id="search"
                            v-model="search"
                            placeholder="Product/ref/notes..."
                            class="sm:w-64"
                        />
                    </div>
                    <div class="space-y-1">
                        <Label for="type">Type</Label>
                        <select
                            id="type"
                            v-model="type"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm sm:w-40"
                        >
                            <option value="">All</option>
                            <option value="in">IN</option>
                            <option value="out">OUT</option>
                        </select>
                    </div>
                </div>
            </CardHeader>
            <CardContent class="space-y-4">
                <div v-if="stockMovements.data.length" class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b text-left text-muted-foreground"
                            >
                                <th class="py-2 pr-3 font-medium">Time</th>
                                <th class="py-2 pr-3 font-medium">Product</th>
                                <th class="py-2 pr-3 font-medium">Type</th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    Qty
                                </th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    Before
                                </th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    After
                                </th>
                                <th class="py-2 pr-3 font-medium">Reference</th>
                                <th class="py-2 font-medium">By</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="m in stockMovements.data"
                                :key="m.id"
                                class="border-b last:border-0"
                            >
                                <td
                                    class="py-2 pr-3 text-xs text-muted-foreground"
                                >
                                    {{
                                        m.created_at
                                            ? new Date(
                                                  m.created_at,
                                              ).toLocaleString()
                                            : '-'
                                    }}
                                </td>
                                <td class="py-2 pr-3">
                                    <div class="font-medium">
                                        {{ m.product?.name ?? '-' }}
                                    </div>
                                    <div
                                        class="font-mono text-xs text-muted-foreground"
                                    >
                                        {{ m.product?.sku ?? '' }}
                                    </div>
                                </td>
                                <td class="py-2 pr-3">
                                    <StatusBadge :status="m.type" />
                                </td>
                                <td
                                    class="py-2 pr-3 text-right font-semibold"
                                    :class="
                                        m.type === 'out'
                                            ? 'text-destructive'
                                            : 'text-green-600'
                                    "
                                >
                                    {{ m.type === 'out' ? '-' : '+'
                                    }}{{ m.quantity }}
                                </td>
                                <td class="py-2 pr-3 text-right">
                                    {{ m.stock_before }}
                                </td>
                                <td class="py-2 pr-3 text-right">
                                    {{ m.stock_after }}
                                </td>
                                <td class="py-2 pr-3">
                                    <div>{{ m.reference || '-' }}</div>
                                    <div
                                        v-if="m.notes"
                                        class="text-xs text-muted-foreground"
                                    >
                                        {{ m.notes }}
                                    </div>
                                </td>
                                <td class="py-2">
                                    {{ m.creator?.name ?? '-' }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="No stock movements"
                    description="Belum ada pergerakan stok."
                />
                <Pagination :links="stockMovements.links" />
            </CardContent>
        </Card>
    </div>
</template>
