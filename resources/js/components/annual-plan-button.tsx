import { Download } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { useCan } from '@/hooks/use-can';
import info from '@/routes/info';

export type AnnualPlanSummary = {
    year: number;
    /** Without category the regulation gives no plan to the company. */
    category: string | null;
};

/**
 * Downloads the annual plan of the current company, or says why it has none.
 * Nothing for who can not read it.
 */
export default function AnnualPlanButton({
    plan,
}: {
    plan: AnnualPlanSummary;
}) {
    const can = useCan();

    if (!can('read.annual-plan')) {
        return null;
    }

    if (!plan.category) {
        return (
            <p className="max-w-64 text-xs text-muted-foreground">
                Sin plan anual: la norma no asigna categoría a esta empresa por
                su número de empleados y su nivel de riesgo.
            </p>
        );
    }

    return (
        <Button asChild variant="outline">
            <a href={info.annualPlan.url()} download>
                <Download />
                Descargar plan anual {plan.year}
            </a>
        </Button>
    );
}
