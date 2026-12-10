import { Link } from '@inertiajs/react';
import {
    BookOpen,
    LucideBuilding2,
    FolderGit2,
    LayoutGrid,
    Landmark,
    FileText
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';
import companies from '@/routes/companies';
import sisat from '@/routes/sisat';
import femo from '@/routes/femo';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Guía de Inicio',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Empresas',
        href: companies.index(),
        icon: LucideBuilding2,
    },
    {
        title: 'Evaluaciones FEMO',
        href: femo.index(),
        icon: FileText,
    },
    {
        title: 'Ausentismo',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Grupos Vulnerables',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'EPP',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Capacitaciones',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'SISAT y Plan Anual',
        href: sisat.index(),
        icon: Landmark,
    },
    {
        title: 'Indicadores',
        href: dashboard(),
        icon: LayoutGrid,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
