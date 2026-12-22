<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import {
    Bell,
    Boxes,
    ClipboardList,
    LayoutGrid,
    Package,
    ShieldAlert,
    ShieldCheck,
    ShoppingCart,
    UserCog,
    Users,
} from '@lucide/vue';
import { useEchoNotification } from '@laravel/echo-vue';
import { computed, ref, watch } from 'vue';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Badge } from '@/components/ui/badge';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuGroup,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    SidebarMenuSub,
    SidebarMenuSubButton,
    SidebarMenuSubItem,
} from '@/components/ui/sidebar';
import { usePermissions } from '@/composables/usePermissions';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

type Notif = {
    id: string;
    type: string;
    data?: { message?: string; title?: string };
    read_at: string | null;
    created_at: string | null;
};

type LowStockPayload = {
    title: string;
    message: string;
    product_id: string;
    sku: string;
    product_name: string;
    available_stock: number;
    minimum_stock: number;
};

type AuthProps = {
    user?: { id: string } | null;
    unreadNotificationsCount?: number;
    notifications?: Notif[];
};

const page = usePage();
const { can, canAny } = usePermissions();

const auth = computed(() => (page.props.auth ?? {}) as AuthProps);
const unreadCount = ref(Number(auth.value.unreadNotificationsCount ?? 0));
const notifications = ref<Notif[]>(auth.value.notifications ?? []);

watch(
    auth,
    (value) => {
        unreadCount.value = Number(value.unreadNotificationsCount ?? 0);
        notifications.value = value.notifications ?? [];
    },
    { deep: true },
);

const mainNavItems = computed<NavItem[]>(() =>
    can('dashboard')
        ? [
              {
                  title: 'Dashboard',
                  href: dashboard(),
                  icon: LayoutGrid,
              },
          ]
        : [],
);

const showUsersMenu = computed(() =>
    canAny(['admin.users.index', 'admin.roles.index']),
);
const showPermissionMenu = computed(() =>
    canAny(['admin.permission-access.index', 'admin.permission-fails.index']),
);
const showProductsMenu = computed(() =>
    canAny(['products.index', 'stock-movements.index']),
);
const showOrdersMenu = computed(() => canAny(['orders.index']));
const showNotifications = computed(() => can('notifications.index'));

const userId = auth.value.user?.id;
if (userId && showNotifications.value && import.meta.env.VITE_REVERB_APP_KEY) {
    useEchoNotification<LowStockPayload>(
        `App.Models.User.${userId}`,
        (notification) => {
            if (
                notifications.value.some((item) => item.id === notification.id)
            ) {
                return;
            }

            notifications.value = [
                {
                    id: notification.id,
                    type: notification.type,
                    data: {
                        title: notification.title,
                        message: notification.message,
                    },
                    read_at: null,
                    created_at: new Date().toISOString(),
                },
                ...notifications.value,
            ].slice(0, 8);
            unreadCount.value += 1;
        },
    );
}

const footerNavItems: NavItem[] = [];

function markAllRead() {
    router.post('/notifications/mark-all-read', {}, { preserveScroll: true });
}

function markRead(id: string) {
    router.post(`/notifications/${id}/read`, {}, { preserveScroll: true });
}
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton
                        v-if="can('dashboard')"
                        size="lg"
                        as-child
                    >
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                    <SidebarMenuButton v-else size="lg">
                        <AppLogo />
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain v-if="mainNavItems.length" :items="mainNavItems" />

            <SidebarGroup
                v-if="showProductsMenu || showOrdersMenu"
                class="px-2 py-0"
            >
                <SidebarGroupLabel>Inventory</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem v-if="canAny(['products.index'])">
                        <SidebarMenuButton as-child tooltip="Products">
                            <Link href="/products"
                                ><Package /><span>Products</span></Link
                            >
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem v-if="canAny(['stock-movements.index'])">
                        <SidebarMenuButton as-child tooltip="Stock Movements">
                            <Link href="/stock-movements"
                                ><Boxes /><span>Stock Movements</span></Link
                            >
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                    <SidebarMenuItem v-if="showOrdersMenu">
                        <SidebarMenuButton as-child tooltip="Orders">
                            <Link href="/orders"
                                ><ShoppingCart /><span>Orders</span></Link
                            >
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup v-if="showUsersMenu" class="px-2 py-0">
                <SidebarGroupLabel>Users</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton tooltip="Users">
                            <Users />
                            <span>Users</span>
                        </SidebarMenuButton>
                        <SidebarMenuSub>
                            <SidebarMenuSubItem
                                v-if="canAny(['admin.users.index'])"
                            >
                                <SidebarMenuSubButton as-child>
                                    <Link href="/admin/users"
                                        ><span>User</span></Link
                                    >
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                            <SidebarMenuSubItem
                                v-if="canAny(['admin.roles.index'])"
                            >
                                <SidebarMenuSubButton as-child>
                                    <Link href="/admin/roles"
                                        ><span>Role</span></Link
                                    >
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                        </SidebarMenuSub>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>

            <SidebarGroup v-if="showPermissionMenu" class="px-2 py-0">
                <SidebarGroupLabel>Permission</SidebarGroupLabel>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton tooltip="Permission">
                            <ShieldCheck />
                            <span>Permission</span>
                        </SidebarMenuButton>
                        <SidebarMenuSub>
                            <SidebarMenuSubItem
                                v-if="canAny(['admin.permission-access.index'])"
                            >
                                <SidebarMenuSubButton as-child>
                                    <Link href="/admin/permission-access"
                                        ><span>Permission Access</span></Link
                                    >
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                            <SidebarMenuSubItem
                                v-if="canAny(['admin.permission-access.index'])"
                            >
                                <SidebarMenuSubButton as-child>
                                    <Link href="/admin/permission-access"
                                        ><span>Permission Auth</span></Link
                                    >
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                            <SidebarMenuSubItem
                                v-if="canAny(['admin.permission-access.index'])"
                            >
                                <SidebarMenuSubButton as-child>
                                    <Link href="/admin/permission-access"
                                        ><span>Permission Role</span></Link
                                    >
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                            <SidebarMenuSubItem
                                v-if="canAny(['admin.permission-fails.index'])"
                            >
                                <SidebarMenuSubButton as-child>
                                    <Link href="/admin/permission-fails"
                                        ><span>Permission Fail</span></Link
                                    >
                                </SidebarMenuSubButton>
                            </SidebarMenuSubItem>
                        </SidebarMenuSub>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarGroup>
        </SidebarContent>

        <SidebarFooter>
            <SidebarMenu v-if="showNotifications" class="px-2">
                <SidebarMenuItem>
                    <DropdownMenu>
                        <DropdownMenuTrigger as-child>
                            <SidebarMenuButton
                                tooltip="Notifications"
                                class="justify-between"
                            >
                                <span class="flex items-center gap-2"
                                    ><Bell class="size-4" /><span
                                        >Notifications</span
                                    ></span
                                >
                                <Badge
                                    v-if="unreadCount > 0"
                                    variant="destructive"
                                    class="ml-auto"
                                    >{{ unreadCount }}</Badge
                                >
                            </SidebarMenuButton>
                        </DropdownMenuTrigger>
                        <DropdownMenuContent
                            align="start"
                            side="right"
                            class="w-80"
                        >
                            <DropdownMenuLabel
                                class="flex items-center justify-between"
                            >
                                <span>Notifications</span>
                                <button
                                    v-if="
                                        unreadCount > 0 &&
                                        can('notifications.mark-all-read')
                                    "
                                    type="button"
                                    class="text-xs font-normal text-primary underline"
                                    @click="markAllRead"
                                >
                                    Mark all as read
                                </button>
                            </DropdownMenuLabel>
                            <DropdownMenuSeparator />
                            <DropdownMenuGroup v-if="notifications.length">
                                <DropdownMenuItem
                                    v-for="n in notifications"
                                    :key="n.id"
                                    class="flex flex-col items-start gap-1 py-2"
                                    @select.prevent="
                                        !n.read_at &&
                                        can('notifications.read') &&
                                        markRead(n.id)
                                    "
                                >
                                    <div class="flex w-full items-center gap-2">
                                        <span
                                            class="line-clamp-1 text-sm font-medium"
                                            >{{
                                                (n.data?.title as string) ||
                                                n.type
                                            }}</span
                                        >
                                        <span
                                            v-if="!n.read_at"
                                            class="ml-auto size-2 shrink-0 rounded-full bg-primary"
                                        />
                                    </div>
                                    <span
                                        class="line-clamp-2 text-xs text-muted-foreground"
                                        >{{
                                            (n.data?.message as string) ||
                                            'No details'
                                        }}</span
                                    >
                                </DropdownMenuItem>
                            </DropdownMenuGroup>
                            <div
                                v-else
                                class="px-2 py-6 text-center text-sm text-muted-foreground"
                            >
                                No notifications
                            </div>
                            <DropdownMenuSeparator />
                            <DropdownMenuItem as-child>
                                <Link
                                    href="/notifications"
                                    class="w-full justify-center"
                                    >View all</Link
                                >
                            </DropdownMenuItem>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </SidebarMenuItem>
            </SidebarMenu>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
