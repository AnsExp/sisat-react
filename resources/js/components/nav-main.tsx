import { Link } from '@inertiajs/react';
import {
    SidebarGroup,
    SidebarGroupContent,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/hooks/use-current-url';
import { toUrl } from '@/lib/utils';
import type { NavGroup, NavItem } from '@/types';

/**
 * Length of the longest path of the item that holds the current page, or 0.
 */
function matchLength(item: NavItem, currentUrl: string): number {
    return Math.max(
        0,
        ...[item.href, ...(item.activeOn ?? [])]
            .map(toUrl)
            .filter(
                (path) =>
                    currentUrl === path || currentUrl.startsWith(`${path}/`),
            )
            .map((path) => path.length),
    );
}

/**
 * The groups of the sidebar. Only one entry is marked as current: the one
 * with the most specific path, so the detail pages mark their module and the
 * shortcuts to a SISAT activity win over the SISAT.
 */
export function NavMain({ groups }: { groups: NavGroup[] }) {
    const { currentUrl } = useCurrentUrl();

    const current = groups
        .flatMap((group) => group.items)
        .reduce<{ item: NavItem | null; length: number }>(
            (best, item) => {
                const length = matchLength(item, currentUrl);

                return length > best.length ? { item, length } : best;
            },
            { item: null, length: 0 },
        ).item;

    return groups.map((group) => (
        <SidebarGroup key={group.title ?? 'main'} className="py-1">
            {group.title && (
                <SidebarGroupLabel>{group.title}</SidebarGroupLabel>
            )}
            <SidebarGroupContent>
                <SidebarMenu>
                    {group.items.map((item) => (
                        <SidebarMenuItem key={item.title}>
                            <SidebarMenuButton
                                asChild
                                isActive={item === current}
                                tooltip={item.title}
                                className="data-[active=true]:[&>svg]:text-sidebar-primary"
                            >
                                <Link
                                    href={item.href}
                                    prefetch
                                    aria-current={
                                        item === current ? 'page' : undefined
                                    }
                                >
                                    {item.icon && <item.icon />}
                                    <span>{item.title}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    ))}
                </SidebarMenu>
            </SidebarGroupContent>
        </SidebarGroup>
    ));
}
