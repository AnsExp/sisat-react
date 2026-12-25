import { Link } from '@inertiajs/react';
import {
    Building2,
    CalendarDays,
    CalendarX,
    ClipboardCheck,
    ClipboardPlus,
    GraduationCap,
    HardHat,
    HeartHandshake,
    Info,
    LayoutGrid,
    PenLine,
    ScrollText,
    Stethoscope,
    TriangleAlert,
    UserCog,
    Users,
} from 'lucide-react';
import AppLogo from '@/components/app-logo';
import { CompanySwitcher } from '@/components/company-switcher';
import { dispensaryViews } from '@/components/dispensary/dispensary-tabs';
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
import { useCan } from '@/hooks/use-can';
import { dashboard } from '@/routes';
import absences from '@/routes/absences';
import auditLogs from '@/routes/audit-logs';
import companies from '@/routes/companies';
import electronicSignature from '@/routes/electronic-signature';
import employees from '@/routes/employees';
import epp from '@/routes/epp';
import femo from '@/routes/femo';
import holidays from '@/routes/holidays';
import info from '@/routes/info';
import riskMatrices from '@/routes/risk-matrices';
import sisat from '@/routes/sisat';
import training from '@/routes/training';
import users from '@/routes/users';
import vulnerabilityGroups from '@/routes/vulnerability-groups';
import type { NavGroup, NavItem } from '@/types';

/** One entry for all the views of the panel; see AppSidebar. */
const dispensaryNavItem: NavItem = {
    title: 'Dispensario',
    href: dispensaryViews[0].href,
    icon: Stethoscope,
    activeOn: dispensaryViews.map((view) => view.href),
};

/** Entries by area of work; each user sees only the ones they can open. */
const navGroups: NavGroup[] = [
    {
        items: [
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
        ],
    },
    {
        title: 'Salud ocupacional',
        items: [
            {
                title: 'Evaluaciones FEMO',
                href: femo.index(),
                icon: ClipboardPlus,
                permission: 'read.femo',
            },
            dispensaryNavItem,
            {
                title: 'Ausentismo',
                href: absences.index(),
                icon: CalendarX,
                permission: 'read.absences',
            },
            {
                title: 'Grupos Vulnerables',
                href: vulnerabilityGroups.index(),
                icon: HeartHandshake,
                permission: 'read.vulnerability-groups',
            },
        ],
    },
    {
        title: 'Seguridad',
        items: [
            {
                title: 'Matriz de Riesgos',
                href: riskMatrices.index(),
                icon: TriangleAlert,
                permission: 'read.risk-matrices',
            },
            {
                title: 'EPP',
                href: epp.activity(),
                icon: HardHat,
                activeOn: [
                    sisat.activity({
                        module: 'information-analysis',
                        activity: 'ppe-efficiency-evaluation',
                    }),
                ],
                permission: 'read.sisat',
            },
            {
                title: 'Capacitaciones',
                href: training.activity(),
                icon: GraduationCap,
                activeOn: [
                    sisat.activity({
                        module: 'communication-training',
                        activity: 'health-safety-training',
                    }),
                ],
                permission: 'read.sisat',
            },
        ],
    },
    {
        title: 'Cumplimiento',
        items: [
            {
                title: 'SISAT y Plan Anual',
                href: sisat.show(),
                icon: ClipboardCheck,
                permission: 'read.sisat',
            },
            {
                title: 'Firma electrónica',
                href: electronicSignature.index(),
                icon: PenLine,
                permission: 'sign.documents',
            },
        ],
    },
    {
        title: 'Administración',
        items: [
            {
                title: 'Información',
                href: info.show(),
                icon: Info,
                permission: 'read.company-info',
            },
            {
                title: 'Empresas',
                href: companies.index(),
                icon: Building2,
                permission: 'read.companies',
            },
            {
                title: 'Usuarios',
                href: users.index(),
                icon: UserCog,
                permission: 'read.users',
            },
            {
                title: 'Días festivos',
                href: holidays.index(),
                icon: CalendarDays,
                permission: 'read.holidays',
            },
            {
                title: 'Auditoría',
                href: auditLogs.index(),
                icon: ScrollText,
                permission: 'read.audit-logs',
            },
        ],
    },
];

export function AppSidebar() {
    const can = useCan();
    // The entry of the dispensary opens the first view the user can see.
    const dispensaryView = dispensaryViews.find((view) => can(view.permission));

    const visibleGroups = navGroups
        .map((group) => ({
            ...group,
            items: group.items.flatMap((item) => {
                if (item === dispensaryNavItem) {
                    return dispensaryView
                        ? [{ ...item, href: dispensaryView.href }]
                        : [];
                }

                return !item.permission || can(item.permission) ? [item] : [];
            }),
        }))
        .filter((group) => group.items.length > 0);

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton asChild tooltip="Ir al inicio">
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
                <CompanySwitcher />
            </SidebarHeader>

            {/* Collapsed, it still scrolls: the icons may not fit. */}
            <SidebarContent className="gap-0 group-data-[collapsible=icon]:overflow-y-auto">
                <NavMain groups={visibleGroups} />
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
