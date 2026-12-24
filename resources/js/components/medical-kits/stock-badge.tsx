import { Badge } from '@/components/ui/badge';
import type { MedicalKit } from '@/types';

/** Whether the medication has to be restocked. */
export default function StockBadge({ kit }: { kit: MedicalKit }) {
    if (kit.stock === 0) {
        return <Badge variant="destructive">Agotado</Badge>;
    }

    return kit.is_low_stock ? (
        <Badge className="bg-warning/10 text-warning">Stock bajo</Badge>
    ) : (
        <Badge variant="secondary">Disponible</Badge>
    );
}
