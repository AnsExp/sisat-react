import { Head } from '@inertiajs/react';
import DashboardHeader from '@/components/dashboard/dashboard-header';
import ExamsChart from '@/components/dashboard/exams-chart';
import IncidentsChart from '@/components/dashboard/incidents-chart';
import KpiCards from '@/components/dashboard/kpi-cards';
import ModuleComplianceChart from '@/components/dashboard/module-compliance-chart';
import RiskLevelChart from '@/components/dashboard/risk-level-chart';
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
    currentCompany: Company;
    kpis: DashboardKpi[];
    moduleCompliance: ModuleComplianceItem[];
    incidents: IncidentsItem[];
    riskLevels: RiskLevelItem[];
    exams: ExamsItem[];
};

export default function Dashboard({
    kpis,
    moduleCompliance,
    incidents,
    riskLevels,
    exams,
    currentCompany: company,
}: DashboardProps) {
    return (
        <>
            <Head title="Dashboard" />
            <div className="flex h-full flex-1 flex-col gap-4 overflow-x-auto p-4">
                <DashboardHeader company={company} />

                <div>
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
