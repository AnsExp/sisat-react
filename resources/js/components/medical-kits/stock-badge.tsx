import { Badge } from '@/components/ui/badge';
import type { MedicalKit } from '@/types';

/** Whether the medication has to be restocked. */
export default function StockBadge({ kit }: { kit: MedicalKit }) {
    if (kit.stock === 0) {
        return <Badge variant="destructive">Agotado</Badge>;
    }

    return kit.is_low_stock ? (
        <Badge className="bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200">
            Stock bajo
        </Badge>
    ) : (
        <Badge variant="secondary">Disponible</Badge>
    );
}
