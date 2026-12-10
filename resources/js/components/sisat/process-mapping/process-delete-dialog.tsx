import ConfirmDeleteDialog from '@/components/confirm-delete-dialog';
import sisat from '@/routes/sisat';
import type { Company, SisatActivity, SisatModule } from '@/types';
import type { MappedProcess } from './types';

type ProcessDeleteDialogProps = {
    company: Company;
    module: SisatModule;
    activity: SisatActivity;
    /** Process to delete; the dialog is closed while it is null. */
    process: MappedProcess | null;
    /** Closes the dialog: called on cancel and once the process is deleted. */
    onClose: () => void;
};

/**
 * Asks for confirmation before deleting a process of the company, with its
 * map. It closes itself once the server deletes it.
 */
export default function ProcessDeleteDialog({
    company,
    module,
    activity,
    process,
    onClose,
}: ProcessDeleteDialogProps) {
    return (
        <ConfirmDeleteDialog
            form={sisat.result.form({ company, module, activity })}
            open={process !== null}
            onOpenChange={(open) => !open && onClose()}
            title="Eliminar proceso"
            description={`Se eliminará el proceso «${process?.name ?? ''}» junto con su mapa. Esta acción no se puede deshacer.`}
        >
            <input type="hidden" name="step" value="delete" />
            <input type="hidden" name="result[id]" value={process?.id ?? ''} />
        </ConfirmDeleteDialog>
    );
}
