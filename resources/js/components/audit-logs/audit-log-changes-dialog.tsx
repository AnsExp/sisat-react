import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from "@/components/ui/table";
import { formatDateTime } from "./audit-log-format";
import type { AuditLog } from "./types";

/** A stored value as text: objects as JSON, empty as a dash. */
function display(value: unknown): string {
    if (value === null || value === undefined || value === "") {
        return "—";
    }

    return typeof value === "object" ? JSON.stringify(value) : String(value);
}

/**
 * The fields of one entry of the log, before and after the write.
 */
export default function AuditLogChangesDialog({
    log,
    onOpenChange,
}: {
    log: AuditLog;
    onOpenChange: (open: boolean) => void;
}) {
    const fields = [
        ...new Set([
            ...Object.keys(log.old_data ?? {}),
            ...Object.keys(log.new_data ?? {}),
        ]),
    ];

    return (
        <Dialog open onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-3xl">
                <DialogHeader>
                    <DialogTitle>
                        {log.action_label} · {log.table_label} #{log.record_id}
                    </DialogTitle>
                    <DialogDescription>
                        {log.user ?? "Usuario eliminado"} ·{" "}
                        {formatDateTime(log.created_at)}
                        {log.ip_address && ` · IP ${log.ip_address}`}
                    </DialogDescription>
                </DialogHeader>

                <div className="max-h-[60vh] overflow-auto rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead className="px-3">Campo</TableHead>
                                {log.old_data && (
                                    <TableHead className="px-3">
                                        Antes
                                    </TableHead>
                                )}
                                {log.new_data && (
                                    <TableHead className="px-3">
                                        {log.old_data ? "Después" : "Valor"}
                                    </TableHead>
                                )}
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            {fields.map((field) => (
                                <TableRow key={field}>
                                    <TableCell className="px-3 align-top font-mono text-xs">
                                        {field}
                                    </TableCell>
                                    {log.old_data && (
                                        <TableCell className="px-3 align-top text-xs break-all whitespace-normal text-muted-foreground">
                                            {display(log.old_data[field])}
                                        </TableCell>
                                    )}
                                    {log.new_data && (
                                        <TableCell className="px-3 align-top text-xs break-all whitespace-normal">
                                            {display(log.new_data[field])}
                                        </TableCell>
                                    )}
                                </TableRow>
                            ))}
                        </TableBody>
                    </Table>
                </div>

                {log.agent && (
                    <p className="text-xs break-all text-muted-foreground">
                        {log.agent}
                    </p>
                )}
            </DialogContent>
        </Dialog>
    );
}
