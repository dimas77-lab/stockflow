export type User = {
    id: string;
    name: string;
    email: string;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    created_at?: string;
    updated_at?: string;
    role?: {
        id: string;
        name: string;
        slug: string;
        is_super_admin: boolean;
    } | null;
    is_super_admin?: boolean;
    [key: string]: unknown;
};

export type Auth = {
    user: User | null;
    permissions: string[];
    unreadNotificationsCount: number;
};

export type Passkey = {
    id: number;
    name: string;
    authenticator: string | null;
    created_at_diff: string;
    last_used_at_diff: string | null;
};

export type TwoFactorConfigContent = {
    title: string;
    description: string;
    buttonText: string;
};
