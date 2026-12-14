import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import {
    BookOpen,
    FolderGit2,
    LayoutGrid,
    Landmark,
    FileText,
    Info,
    HeartHandshake
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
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
} from '@/components/ui/sidebar';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard } from '@/routes';
import currentCompanyRoutes from '@/routes/current-company';
import type { NavItem } from '@/types';
import sisat from '@/routes/sisat';
import vulnerabilityGroups from '@/routes/vulnerability-groups';
import femo from '@/routes/femo';
import info from '@/routes/info';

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
        href: vulnerabilityGroups.index(),
        icon: HeartHandshake,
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
        href: sisat.show(),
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
    {
        title: 'Información de Empresa',
        href: info.show(),
        icon: Info,
    },
];

export function AppSidebar() {

    const { currentCompany, allowedCompanies } = usePage().props;
    const [switching, setSwitching] = useState(false);

    const switchCompany = (slug: string) => {
        router.put(currentCompanyRoutes.update(slug), {}, {
            preserveScroll: true,
            onStart: () => setSwitching(true),
            onFinish: () => setSwitching(false),
        });
    };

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

            {currentCompany && (
                <SidebarGroup className="py-0 group-data-[collapsible=icon]:hidden">
                    <SidebarGroupLabel>Empresa</SidebarGroupLabel>
                    <Select
                        value={currentCompany.slug}
                        onValueChange={switchCompany}
                        disabled={switching || allowedCompanies.length < 2}
                    >
                        <SelectTrigger className="w-full">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            {allowedCompanies.map((company) => (
                                <SelectItem key={company.id} value={company.slug}>
                                    {company.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </SidebarGroup>
            )}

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
