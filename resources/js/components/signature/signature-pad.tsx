import { useEffect, useImperativeHandle, useRef } from "react";
import type { PointerEvent, Ref } from "react";
import { cn } from "@/lib/utils";

/** What a parent can do with the pad. */
export type SignaturePadHandle = {
    clear: () => void;
    /** The signature as a JPEG data URL on white, or null when empty. */
    toDataUrl: () => string | null;
};

/** Width ÷ height of the pad, the same shape as the signature box of the PDF. */
const ASPECT_RATIO = 3;

/** Width of the stroke, in CSS pixels. */
const LINE_WIDTH = 2.5;

/**
 * Area to sign with the company's signature pad (it works as a mouse), a
 * finger or a pen. The signature is exported as JPEG on a white background:
 * the server stamps it on the PDF without the GD extension. It is never
 * stored.
 */
export default function SignaturePad({
    ref,
    onChange,
    className,
}: {
    ref?: Ref<SignaturePadHandle>;
    /** Called with whether something is drawn. */
    onChange?: (hasSignature: boolean) => void;
    className?: string;
}) {
    const canvasRef = useRef<HTMLCanvasElement>(null);
    const isDrawing = useRef(false);
    const hasSignature = useRef(false);

    /** Paints the canvas white, sized for the screen density. */
    const reset = () => {
        const canvas = canvasRef.current;

        if (!canvas) {
            return;
        }

        const ratio = window.devicePixelRatio || 1;
        canvas.width = canvas.offsetWidth * ratio;
        canvas.height = canvas.offsetHeight * ratio;

        const context = canvas.getContext("2d")!;
        context.scale(ratio, ratio);
        context.fillStyle = "#ffffff";
        context.fillRect(0, 0, canvas.offsetWidth, canvas.offsetHeight);
        context.lineWidth = LINE_WIDTH;
        context.lineCap = "round";
        context.lineJoin = "round";
        context.strokeStyle = "#111827";

        hasSignature.current = false;
        onChange?.(false);
    };

    // Sizing on mount; a resize would stretch the drawing, so it starts over.
    useEffect(() => {
        reset();
        window.addEventListener("resize", reset);

        return () => window.removeEventListener("resize", reset);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, []);

    useImperativeHandle(ref, () => ({
        clear: reset,
        toDataUrl: () =>
            hasSignature.current
                ? (canvasRef.current?.toDataURL("image/jpeg", 0.9) ?? null)
                : null,
    }));

    const point = (event: PointerEvent<HTMLCanvasElement>) => {
        const rect = event.currentTarget.getBoundingClientRect();

        return { x: event.clientX - rect.left, y: event.clientY - rect.top };
    };

    const start = (event: PointerEvent<HTMLCanvasElement>) => {
        event.preventDefault();
        event.currentTarget.setPointerCapture(event.pointerId);
        isDrawing.current = true;

        const context = event.currentTarget.getContext("2d")!;
        const { x, y } = point(event);
        context.beginPath();
        context.moveTo(x, y);
        // A single tap leaves a dot.
        context.lineTo(x + 0.1, y + 0.1);
        context.stroke();
    };

    const move = (event: PointerEvent<HTMLCanvasElement>) => {
        if (!isDrawing.current) {
            return;
        }

        const context = event.currentTarget.getContext("2d")!;
        const { x, y } = point(event);
        context.lineTo(x, y);
        context.stroke();

        if (!hasSignature.current) {
            hasSignature.current = true;
            onChange?.(true);
        }
    };

    const end = () => {
        isDrawing.current = false;
    };

    return (
        <canvas
            ref={canvasRef}
            onPointerDown={start}
            onPointerMove={move}
            onPointerUp={end}
            onPointerLeave={end}
            onPointerCancel={end}
            style={{ aspectRatio: ASPECT_RATIO }}
            className={cn(
                "w-full cursor-crosshair touch-none rounded-md border bg-white",
                className,
            )}
            aria-label="Área de firma"
        />
    );
}
