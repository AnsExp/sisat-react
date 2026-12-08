export type UserResource = {
    id: number;
    name: string;
    email: string;
    email_verified_at: string | null;
    two_factor_enabled: boolean;
    roles?: string[];
    created_at: string | null;
    updated_at: string | null;
};
