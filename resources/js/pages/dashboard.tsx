import { Head, router } from '@inertiajs/react';
import { useState } from 'react';
import DashboardHeader from '@/components/dashboard/dashboard-header';
import ExamsChart from '@/components/dashboard/exams-chart';
import IncidentsChart from '@/components/dashboard/incidents-chart';
import KpiCards from '@/components/dashboard/kpi-cards';
import ModuleComplianceChart from '@/components/dashboard/module-compliance-chart';
import RiskLevelChart from '@/components/dashboard/risk-level-chart';
import { cn } from '@/lib/utils';
import { dashboard } from '@/routes';
import type {
    Company,
    DashboardKpi,
    ExamsItem,
    IncidentsItem,
    ModuleComplianceItem,
    RiskLevelItem,
} from '@/types';

type DashboardProps = {
    companies: Company[];
    selectedCompanyId: number | null;
    kpis: DashboardKpi[];
    moduleCompliance: ModuleComplianceItem[];
    incidents: IncidentsItem[];
    riskLevels: RiskLevelItem[];
    exams: ExamsItem[];
};

const chartProps = [
    'selectedCompanyId',
    'kpis',
    'moduleCompliance',
    'incidents',
    'riskLevels',
    'exams',
];

export default function Dashboard({
    companies,
    selectedCompanyId: initialCompanyId,
    kpis,
    moduleCompliance,
    incidents,
    riskLevels,
    exams,
}: DashboardProps) {
    const [selectedCompanyId, setSelectedCompanyId] = useState<string>(
        initialCompanyId ? String(initialCompanyId) : '',
    );
    const [isLoadingCharts, setIsLoadingCharts] = useState(false);

    const handleCompanyChange = (companyId: string) => {
        setSelectedCompanyId(companyId);

        router.visit(dashboard({ query: { company: companyId } }), {
            only: chartProps,
            preserveState: true,
            preserveScroll: true,
            replace: true,
            onStart: () => setIsLoadingCharts(true),
            onFinish: () => setIsLoadingCharts(false),
        });
    };

    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <DashboardHeader
                    companies={companies}
                    selectedCompanyId={selectedCompanyId}
                    onCompanyChange={handleCompanyChange}
                />

                <div
                    className={cn(
                        'flex flex-col gap-4 transition-opacity',
                        isLoadingCharts && 'pointer-events-none opacity-50',
                    )}
                    aria-busy={isLoadingCharts}
                >
                    <KpiCards kpis={kpis} />

                    <div className="grid gap-4 lg:grid-cols-7">
                        <ModuleComplianceChart
                            data={moduleCompliance}
                            className="lg:col-span-4"
                        />
                        <RiskLevelChart
                            data={riskLevels}
                            className="lg:col-span-3"
                        />
                    </div>

                    <div className="grid gap-4 lg:grid-cols-2">
                        <IncidentsChart data={incidents} />
                        <ExamsChart data={exams} />
                    </div>
                </div>
            </div>
        </>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
