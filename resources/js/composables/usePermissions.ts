import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

export function usePermissions() {
    const page = usePage();

    const permissions = computed<string[]>(() => {
        const raw = (page.props.auth as { permissions?: string[] } | undefined)
            ?.permissions;
        return Array.isArray(raw) ? raw : [];
    });

    const isSuperAdmin = computed(() => {
        const auth = page.props.auth as
            | { user?: { is_super_admin?: boolean } | null }
            | undefined;
        return (
            Boolean(auth?.user?.is_super_admin) ||
            permissions.value.includes('*')
        );
    });

    function can(permission: string): boolean {
        if (isSuperAdmin.value) return true;
        if (permissions.value.includes(permission)) return true;
        // Allow parent menu visibility when any child route is granted.
        if (
            permissions.value.some(
                (p) => p === permission || p.startsWith(permission + '.'),
            )
        )
            return true;
        return false;
    }

    function canAny(items: string[]): boolean {
        return items.some((item) => can(item));
    }

    return { permissions, isSuperAdmin, can, canAny };
}
