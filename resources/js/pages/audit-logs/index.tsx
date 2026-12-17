import { Deferred, Head, router } from "@inertiajs/react";
import { useState } from "react";
import AuditLogChangesDialog from "@/components/audit-logs/audit-log-changes-dialog";
import AuditLogsTable from "@/components/audit-logs/audit-logs-table";
import type {
    AuditFilterOption,
    AuditFilters,
    AuditLog,
} from "@/components/audit-logs/types";
import Heading from "@/components/heading";
import TableSkeleton from "@/components/table-skeleton";
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from "@/components/ui/select";
import { index as auditLogsIndex } from "@/routes/audit-logs";
import type { Paginated } from "@/types";

type IndexProps = {
    filters: AuditFilters;
    /** Users with entries in the log of the current company. */
    users: AuditFilterOption[];
    /** Tables with entries in the log of the current company. */
    tables: AuditFilterOption[];
    actions: AuditFilterOption[];
    data?: Paginated<AuditLog>;
};

/** Select value of "every option": Radix does not allow an empty value. */
const ALL = "all";

/**
 * Audit log of the current company: who wrote what in the database, and
 * when. Read only.
 */
export default function Index({
    filters,
    users,
    tables,
    actions,
    data,
}: IndexProps) {
    const [shownLog, setShownLog] = useState<AuditLog | null>(null);

    const filter = (name: keyof AuditFilters, value: string) => {
        const query = { ...filters, [name]: value === ALL ? null : value };

        router.get(
            auditLogsIndex.url(),
            Object.fromEntries(
                Object.entries(query).filter(([, item]) => item !== null),
            ),
            { preserveState: true, preserveScroll: true },
        );
    };

    const selects: {
        name: keyof AuditFilters;
        label: string;
        all: string;
        options: AuditFilterOption[];
    }[] = [
        {
            name: "user",
            label: "Usuario",
            all: "Todos los usuarios",
            options: users,
        },
        {
            name: "table",
            label: "Registro",
            all: "Todos los registros",
            options: tables,
        },
        {
            name: "action",
            label: "Acción",
            all: "Todas las acciones",
            options: actions,
        },
    ];

    return (
        <>
            <Head title="Auditoría" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Auditoría"
                    description="Movimientos en la base de datos de la empresa"
                />

                <div className="grid gap-2 sm:grid-cols-3">
                    {selects.map((select) => (
                        <Select
                            key={select.name}
                            value={filters[select.name] ?? ALL}
                            onValueChange={(value) =>
                                filter(select.name, value)
                            }
                        >
                            <SelectTrigger aria-label={select.label}>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value={ALL}>
                                    {select.all}
                                </SelectItem>
                                {select.options.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    ))}
                </div>

                <Deferred data="data" fallback={<TableSkeleton />}>
                    {data && (
                        <AuditLogsTable logs={data} onShow={setShownLog} />
                    )}
                </Deferred>
            </div>

            {shownLog && (
                <AuditLogChangesDialog
                    key={shownLog.id}
                    log={shownLog}
                    onOpenChange={(open) => !open && setShownLog(null)}
                />
            )}
        </>
    );
}

Index.layout = {
    breadcrumbs: [
        {
            title: "Auditoría",
            href: auditLogsIndex(),
        },
    ],
};
