import type { Company } from '@/types';

type DashboardHeaderProps = {
    company: Company;
};

export default function DashboardHeader({ company }: DashboardHeaderProps) {
    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 className="text-xl font-semibold tracking-tight">
                    {company?.name ?? 'Dashboard'}
                </h1>
                <p className="text-sm text-muted-foreground">
                    {company
                        ? [`RUC ${company.ruc}`, company.email]
                              .filter(Boolean)
                              .join(' · ')
                        : 'Selecciona una empresa para ver sus indicadores.'}
                </p>
            </div>
        </div>
    );
}
