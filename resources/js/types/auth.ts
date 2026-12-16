/** A role a user can have in a company, with its label. */
export type CompanyRoleOption = {
    value: string;
    label: string;
};

/** The roles of a user in one company. */
export type UserCompanyRoles = {
    company_id: number;
    roles: string[];
};

export type User = {
    id: number;
    name: string;
    email: string;
    /** MSP professional code, printed on the FEMO. */
    professional_code: string | null;
    avatar?: string;
    email_verified_at: string | null;
    two_factor_enabled?: boolean;
    /** Access to every company and to the users screen. */
    is_super_admin?: boolean;
    /** Roles in each company; loaded on the users screen. */
    company_roles?: UserCompanyRoles[];
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Auth = {
    user: User;
    /** Permissions of the user in the current company (config/segsa_permission.php). */
    permissions: string[];
};

export type TwoFactorSetupData = {
    svg: string;
    url: string;
};

export type TwoFactorSecretKey = {
    secretKey: string;
};
