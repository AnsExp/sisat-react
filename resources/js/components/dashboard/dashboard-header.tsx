import { Building2 } from 'lucide-react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { Company } from '@/types';

type DashboardHeaderProps = {
    companies: Company[];
    selectedCompanyId: string;
    onCompanyChange: (companyId: string) => void;
};

export default function DashboardHeader({
    companies,
    selectedCompanyId,
    onCompanyChange,
}: DashboardHeaderProps) {
    const selectedCompany = companies.find(
        (company) => String(company.id) === selectedCompanyId,
    );

    return (
        <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 className="text-xl font-semibold tracking-tight">
                    {selectedCompany?.name ?? 'Dashboard'}
                </h1>
                <p className="text-sm text-muted-foreground">
                    {selectedCompany
                        ? `RUC ${selectedCompany.ruc} · ${selectedCompany.email}`
                        : 'Selecciona una empresa para ver sus indicadores.'}
                </p>
            </div>

            <Select
                value={selectedCompanyId}
                onValueChange={onCompanyChange}
                disabled={companies.length === 0}
            >
                <SelectTrigger className="w-full sm:w-72">
                    <Building2 className="text-muted-foreground" />
                    <SelectValue placeholder="Selecciona una empresa" />
                </SelectTrigger>
                <SelectContent>
                    {companies.map((company) => (
                        <SelectItem key={company.id} value={String(company.id)}>
                            {company.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}
