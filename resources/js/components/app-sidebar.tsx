import { Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import {
    LayoutGrid,
    Landmark,
    FileText,
    Info,
    HeartHandshake,
    User2,
    CalendarX,
    HardHat,
    GraduationCap,
    Users,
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
import companies from '@/routes/companies';
import users from '@/routes/users';
import absences from '@/routes/absences';
import epp from '@/routes/epp';
import training from '@/routes/training';
import employees from '@/routes/employees';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Trabajadores',
        href: employees.index(),
        icon: Users,
    },
    {
        title: 'Evaluaciones FEMO',
        href: femo.index(),
        icon: FileText,
    },
    {
        title: 'Ausentismo',
        href: absences.index(),
        icon: CalendarX,
    },
    {
        title: 'Grupos Vulnerables',
        href: vulnerabilityGroups.index(),
        icon: HeartHandshake,
    },
    {
        title: 'EPP',
        href: epp.activity(),
        icon: HardHat,
    },
    {
        title: 'Capacitaciones',
        href: training.activity(),
        icon: GraduationCap,
    },
    {
        title: 'SISAT y Plan Anual',
        href: sisat.show(),
        icon: Landmark,
    },
];

const footerUsersItem: NavItem = {
    title: 'Usuarios',
    href: users.index(),
    icon: User2,
};

const footerNavItems: NavItem[] = [
    {
        title: 'Empresas',
        href: companies.index(),
        icon: Landmark,
    },
    {
        title: 'Información',
        href: info.show(),
        icon: Info,
    },
    footerUsersItem,
];

export function AppSidebar() {
    const { auth, currentCompany, allowedCompanies } = usePage().props;
    /** Only super admins manage users. */
    const visibleFooterNavItems = auth.user.is_super_admin
        ? footerNavItems
        : footerNavItems.filter((item) => item !== footerUsersItem);
    const [switching, setSwitching] = useState(false);

    const switchCompany = (slug: string) => {
        router.put(
            currentCompanyRoutes.update(slug),
            {},
            {
                preserveScroll: true,
                onStart: () => setSwitching(true),
                onFinish: () => setSwitching(false),
            },
        );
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
                                <SelectItem
                                    key={company.id}
                                    value={company.slug}
                                >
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
                <NavFooter items={visibleFooterNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
