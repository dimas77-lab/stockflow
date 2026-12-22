<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Boxes, Pencil, Plus, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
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

type Product = {
    id: string;
    sku: string;
    name: string;
    category: string;
    price: string | number;
    stock: number;
    reserved_stock: number;
    available_stock: number;
    minimum_stock: number;
    image_path?: string | null;
    is_active: boolean;
};
type Paginated<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    products: Paginated<Product>;
    filters: {
        search?: string | null;
        category?: string | null;
        low_stock?: boolean | string | null;
        is_active?: string | boolean | null;
        sort_by?: string | null;
        sort_dir?: string | null;
    };
}>();

const search = ref(props.filters.search ?? '');
const category = ref(props.filters.category ?? '');
const lowStock = ref(
    String(props.filters.low_stock ?? '') === '1' ||
        props.filters.low_stock === true,
);
const sortBy = ref(props.filters.sort_by ?? 'created_at');
const sortDir = ref(props.filters.sort_dir ?? 'desc');

function applyFilters(extra: Record<string, unknown> = {}) {
    router.get(
        '/products',
        {
            search: search.value || undefined,
            category: category.value || undefined,
            low_stock: lowStock.value ? 1 : undefined,
            sort_by: sortBy.value || undefined,
            sort_dir: sortDir.value || undefined,
            ...extra,
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
}

let timer: number | undefined;
watch(search, () => {
    window.clearTimeout(timer);
    timer = window.setTimeout(() => applyFilters(), 350);
});
watch([category, lowStock, sortBy, sortDir], () => applyFilters());

const categories = computed(() => {
    const set = new Set<string>();
    for (const p of props.products.data) if (p.category) set.add(p.category);
    if (category.value) set.add(category.value);
    return Array.from(set).sort();
});

function money(v: string | number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(v ?? 0));
}

function deactivate(id: string) {
    if (!confirm('Deactivate this product?')) return;
    router.delete(`/products/${id}`, { preserveScroll: true });
}

// Stock-in modal
const stockModalOpen = ref(false);
const selectedProduct = ref<Product | null>(null);
const stockForm = useForm({
    quantity: 1,
    reference: '',
    notes: '',
});

function openStockIn(product: Product) {
    selectedProduct.value = product;
    stockForm.reset();
    stockForm.quantity = 1;
    stockModalOpen.value = true;
}

function submitStockIn() {
    if (!selectedProduct.value) return;
    stockForm.post(`/products/${selectedProduct.value.id}/stock-in`, {
        preserveScroll: true,
        onSuccess: () => {
            stockModalOpen.value = false;
            stockForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Products" />
    <div class="flex flex-1 flex-col gap-4 p-4">
        <div
            class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between"
        >
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Products</h1>
                <p class="text-sm text-muted-foreground">
                    Kelola produk, stok, dan status aktif.
                </p>
            </div>
            <Button as-child
                ><Link href="/products/create"
                    ><Plus class="mr-2 size-4" />Add Product</Link
                ></Button
            >
        </div>

        <Card>
            <CardHeader class="gap-4">
                <div class="flex flex-col gap-1">
                    <CardTitle>Product List</CardTitle>
                    <CardDescription
                        >Search (debounce), filter kategori/low-stock, sort,
                        pagination.</CardDescription
                    >
                </div>
                <div class="grid gap-3 md:grid-cols-5">
                    <div class="space-y-1 md:col-span-2">
                        <Label for="search">Search</Label>
                        <Input
                            id="search"
                            v-model="search"
                            placeholder="SKU / name / category..."
                        />
                    </div>
                    <div class="space-y-1">
                        <Label for="category">Category</Label>
                        <select
                            id="category"
                            v-model="category"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="">All categories</option>
                            <option v-for="c in categories" :key="c" :value="c">
                                {{ c }}
                            </option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <Label for="sort_by">Sort by</Label>
                        <select
                            id="sort_by"
                            v-model="sortBy"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="created_at">Created</option>
                            <option value="name">Name</option>
                            <option value="sku">SKU</option>
                            <option value="price">Price</option>
                            <option value="stock">Stock</option>
                        </select>
                    </div>
                    <div class="space-y-1">
                        <Label for="sort_dir">Direction</Label>
                        <select
                            id="sort_dir"
                            v-model="sortDir"
                            class="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="desc">Desc</option>
                            <option value="asc">Asc</option>
                        </select>
                    </div>
                </div>
                <label class="flex items-center gap-2 text-sm">
                    <input
                        v-model="lowStock"
                        type="checkbox"
                        class="size-4 rounded border-input"
                    />
                    Tampilkan low stock saja (available &lt;= minimum)
                </label>
            </CardHeader>
            <CardContent class="space-y-4">
                <div v-if="products.data.length" class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr
                                class="border-b text-left text-muted-foreground"
                            >
                                <th class="py-2 pr-3 font-medium">SKU</th>
                                <th class="py-2 pr-3 font-medium">Name</th>
                                <th class="py-2 pr-3 font-medium">Category</th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    Price
                                </th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    Stock
                                </th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    Reserved
                                </th>
                                <th class="py-2 pr-3 text-right font-medium">
                                    Available
                                </th>
                                <th class="py-2 pr-3 font-medium">Status</th>
                                <th class="py-2 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="product in products.data"
                                :key="product.id"
                                class="border-b last:border-0"
                                :class="
                                    product.available_stock <=
                                    product.minimum_stock
                                        ? 'bg-destructive/5'
                                        : ''
                                "
                            >
                                <td class="py-2 pr-3 font-mono text-xs">
                                    {{ product.sku }}
                                </td>
                                <td class="py-2 pr-3">
                                    <div class="font-medium">
                                        {{ product.name }}
                                    </div>
                                    <div
                                        v-if="
                                            product.available_stock <=
                                            product.minimum_stock
                                        "
                                        class="text-xs text-destructive"
                                    >
                                        Low stock (min
                                        {{ product.minimum_stock }})
                                    </div>
                                </td>
                                <td class="py-2 pr-3">
                                    {{ product.category }}
                                </td>
                                <td class="py-2 pr-3 text-right">
                                    {{ money(product.price) }}
                                </td>
                                <td class="py-2 pr-3 text-right">
                                    {{ product.stock }}
                                </td>
                                <td class="py-2 pr-3 text-right">
                                    {{ product.reserved_stock }}
                                </td>
                                <td
                                    class="py-2 pr-3 text-right font-semibold"
                                    :class="
                                        product.available_stock <=
                                        product.minimum_stock
                                            ? 'text-destructive'
                                            : ''
                                    "
                                >
                                    {{ product.available_stock }}
                                </td>
                                <td class="py-2 pr-3">
                                    <StatusBadge
                                        :status="
                                            product.is_active
                                                ? 'active'
                                                : 'inactive'
                                        "
                                    />
                                </td>
                                <td class="py-2">
                                    <div class="flex justify-end gap-2">
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            @click="openStockIn(product)"
                                        >
                                            <Boxes class="mr-1 size-3.5" />Stock
                                            In
                                        </Button>
                                        <Button
                                            variant="outline"
                                            size="sm"
                                            as-child
                                        >
                                            <Link
                                                :href="`/products/${product.id}/edit`"
                                                ><Pencil
                                                    class="mr-1 size-3.5"
                                                />Edit</Link
                                            >
                                        </Button>
                                        <Button
                                            variant="destructive"
                                            size="sm"
                                            @click="deactivate(product.id)"
                                        >
                                            <Trash2
                                                class="mr-1 size-3.5"
                                            />Deactivate
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <EmptyState
                    v-else
                    title="No products found"
                    description="Coba ubah filter atau tambah produk baru."
                />
                <Pagination :links="products.links" />
            </CardContent>
        </Card>

        <!-- Stock In Modal -->
        <div
            v-if="stockModalOpen"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="stockModalOpen = false"
        >
            <div
                class="w-full max-w-lg rounded-xl border bg-background p-6 shadow-xl"
            >
                <div class="mb-4">
                    <h2 class="text-lg font-semibold">Incoming Stock</h2>
                    <p class="text-sm text-muted-foreground">
                        {{ selectedProduct?.name }} ({{ selectedProduct?.sku }})
                        — available: {{ selectedProduct?.available_stock }}
                    </p>
                </div>
                <form class="space-y-4" @submit.prevent="submitStockIn">
                    <div class="space-y-1">
                        <Label for="qty">Quantity</Label>
                        <Input
                            id="qty"
                            v-model.number="stockForm.quantity"
                            type="number"
                            min="1"
                            required
                        />
                        <p
                            v-if="stockForm.errors.quantity"
                            class="text-sm text-destructive"
                        >
                            {{ stockForm.errors.quantity }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label for="ref">Reference (optional)</Label>
                        <Input
                            id="ref"
                            v-model="stockForm.reference"
                            placeholder="PO-001 / Surat Jalan"
                        />
                        <p
                            v-if="stockForm.errors.reference"
                            class="text-sm text-destructive"
                        >
                            {{ stockForm.errors.reference }}
                        </p>
                    </div>
                    <div class="space-y-1">
                        <Label for="notes">Notes (optional)</Label>
                        <Input
                            id="notes"
                            v-model="stockForm.notes"
                            placeholder="Catatan"
                        />
                        <p
                            v-if="stockForm.errors.notes"
                            class="text-sm text-destructive"
                        >
                            {{ stockForm.errors.notes }}
                        </p>
                    </div>
                    <div class="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            @click="stockModalOpen = false"
                            >Cancel</Button
                        >
                        <Button
                            type="submit"
                            :disabled="stockForm.processing"
                            >{{
                                stockForm.processing ? 'Saving...' : 'Add Stock'
                            }}</Button
                        >
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
