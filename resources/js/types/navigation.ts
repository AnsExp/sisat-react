import type { InertiaLinkProps } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    /** Permission to open it; without it, only the title is shown. */
    permission?: string;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon | null;
    isActive?: boolean;
    /** Other pages that also belong to the item, besides `href`. */
    activeOn?: NonNullable<InertiaLinkProps['href']>[];
    /** Permission needed to show the item; without it, everyone sees it. */
    permission?: string;
};

export type NavGroup = {
    /** Without title, the group has no heading. */
    title?: string;
    items: NavItem[];
};
