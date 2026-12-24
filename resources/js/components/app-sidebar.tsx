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
    ChartArea,
    CalendarDays,
    ScrollText,
    Stethoscope,
    PenLine,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { dispensaryViews } from '@/components/dispensary/dispensary-tabs';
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
import { useCan } from '@/hooks/use-can';
import { useCurrentUrl } from '@/hooks/use-current-url';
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
import riskMatrices from '@/routes/risk-matrices';
import auditLogs from '@/routes/audit-logs';
import holidays from '@/routes/holidays';
import electronicSignature from '@/routes/electronic-signature';

/** One entry for all the views of the panel; see AppSidebar. */
const dispensaryNavItem: NavItem = {
    title: 'Dispensario',
    href: dispensaryViews[0].href,
    icon: Stethoscope,
};

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
        permission: 'read.dashboard',
    },
    {
        title: 'Trabajadores',
        href: employees.index(),
        icon: Users,
        permission: 'read.employees',
    },
    {
        title: 'Evaluaciones FEMO',
        href: femo.index(),
        icon: FileText,
        permission: 'read.femo',
    },
    {
        title: 'Ausentismo',
        href: absences.index(),
        icon: CalendarX,
        permission: 'read.absences',
    },
    dispensaryNavItem,
    {
        title: 'Grupos Vulnerables',
        href: vulnerabilityGroups.index(),
        icon: HeartHandshake,
        permission: 'read.vulnerability-groups',
    },
    {
        title: 'EPP',
        href: epp.activity(),
        icon: HardHat,
        permission: 'read.sisat',
    },
    {
        title: 'Matriz de Riesgos',
        href: riskMatrices.index(),
        icon: ChartArea,
        permission: 'read.risk-matrices',
    },
    {
        title: 'Capacitaciones',
        href: training.activity(),
        icon: GraduationCap,
        permission: 'read.sisat',
    },
    {
        title: 'SISAT y Plan Anual',
        href: sisat.show(),
        icon: Landmark,
        permission: 'read.sisat',
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Firma electrónica',
        href: electronicSignature.index(),
        icon: PenLine,
        permission: 'sign.documents',
    },
    {
        title: 'Empresas',
        href: companies.index(),
        icon: Landmark,
        permission: 'read.companies',
    },
    {
        title: 'Información',
        href: info.show(),
        icon: Info,
        permission: 'read.company-info',
    },
    {
        title: 'Días festivos',
        href: holidays.index(),
        icon: CalendarDays,
        permission: 'read.holidays',
    },
    {
        title: 'Usuarios',
        href: users.index(),
        icon: User2,
        permission: 'read.users',
    },
    {
        title: 'Auditoría',
        href: auditLogs.index(),
        icon: ScrollText,
        permission: 'read.audit-logs',
    },
];

export function AppSidebar() {
    const { currentCompany, allowedCompanies } = usePage().props;
    const can = useCan();
    const visibleFooterNavItems = footerNavItems.filter(
        (item) => !item.permission || can(item.permission),
    );
    const { isCurrentOrParentUrl } = useCurrentUrl();
    // The entry of the dispensary opens the first view the user can see.
    const allowedViews = dispensaryViews.filter((view) => can(view.permission));
    const visibleMainNavItems = mainNavItems.flatMap((item) => {
        if (item !== dispensaryNavItem) {
            return !item.permission || can(item.permission) ? [item] : [];
        }

        return allowedViews.length === 0
            ? []
            : [
                  {
                      ...item,
                      href: allowedViews[0].href,
                      isActive: allowedViews.some((view) =>
                          isCurrentOrParentUrl(view.href),
                      ),
                  },
              ];
    });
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
                        <SelectTrigger
                            title={currentCompany.name}
                            className="w-full *:data-[slot=select-value]:block *:data-[slot=select-value]:truncate"
                        >
                            <SelectValue />
                        </SelectTrigger>
                        {/* Long names wrap instead of leaving the screen. */}
                        <SelectContent
                            align="start"
                            className="max-w-[min(24rem,var(--radix-select-content-available-width))]"
                        >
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
                <NavMain items={visibleMainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={visibleFooterNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
