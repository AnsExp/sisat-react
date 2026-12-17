import { Eraser, PenLine } from "lucide-react";
import { useRef, useState } from "react";
import type { ReactNode } from "react";
import { Button } from "@/components/ui/button";
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from "@/components/ui/dialog";
import { Spinner } from "@/components/ui/spinner";
import SignaturePad from "./signature-pad";
import type { SignaturePadHandle } from "./signature-pad";

type SignatureDialogProps = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    title: string;
    /** Who signs, shown under the pad: name and ID card. */
    signer: ReactNode;
    /** What the signer agrees to. */
    description: ReactNode;
    /** Text of the button that signs. */
    confirmText: string;
    /** Called with the signature (JPEG data URL). */
    onSign: (signature: string) => void;
    processing?: boolean;
};

/**
 * Asks someone to sign on the pad before a document is generated. The
 * signature is only sent with that request and stamped on the document.
 */
export default function SignatureDialog({
    open,
    onOpenChange,
    title,
    signer,
    description,
    confirmText,
    onSign,
    processing = false,
}: SignatureDialogProps) {
    const padRef = useRef<SignaturePadHandle>(null);
    const [hasSignature, setHasSignature] = useState(false);

    const sign = () => {
        const signature = padRef.current?.toDataUrl();

        if (signature) {
            onSign(signature);
        }
    };

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => !processing && onOpenChange(next)}
        >
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <PenLine className="size-5 text-muted-foreground" />
                        {title}
                    </DialogTitle>
                    <DialogDescription>{description}</DialogDescription>
                </DialogHeader>

                <div className="grid gap-2">
                    <SignaturePad ref={padRef} onChange={setHasSignature} />
                    <div className="flex items-start justify-between gap-4">
                        <div className="border-t pt-1 text-sm">{signer}</div>
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            onClick={() => padRef.current?.clear()}
                            disabled={!hasSignature || processing}
                        >
                            <Eraser />
                            Borrar
                        </Button>
                    </div>
                </div>

                <DialogFooter>
                    <Button
                        type="button"
                        variant="ghost"
                        onClick={() => onOpenChange(false)}
                        disabled={processing}
                    >
                        Cancelar
                    </Button>
                    <Button
                        type="button"
                        onClick={sign}
                        disabled={!hasSignature || processing}
                    >
                        {processing && <Spinner />}
                        {confirmText}
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
