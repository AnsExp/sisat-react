import { useId } from 'react';
import type { KeyboardEvent, MouseEvent } from 'react';
import { Spinner } from '@/components/ui/spinner';
import type { PdfPage } from '@/hooks/use-pdf-page';
import {
    placeStamp,
    positionAt,
    STAMP,
} from '@/lib/electronic-signature/stamp-placement';
import type { StampPosition } from '@/lib/electronic-signature/stamp-placement';
import { cn } from '@/lib/utils';

type StampPositionPickerProps = {
    value: StampPosition;
    onChange: (position: StampPosition) => void;
    /** The page of the stamp, from usePdfPage. */
    pdfPage: PdfPage;
    /** Id of the label of the field. */
    labelledBy: string;
};

/** The page drawn while the document opens, or if it cannot be shown. */
const A4 = { width: 595, height: 842 };

/** Points the stamp moves with each press of an arrow key. */
const KEY_STEP = 10;

const KEY_MOVES: Record<string, [number, number]> = {
    ArrowLeft: [-KEY_STEP, 0],
    ArrowRight: [KEY_STEP, 0],
    ArrowUp: [0, KEY_STEP],
    ArrowDown: [0, -KEY_STEP],
};

const percent = (part: number, total: number) => `${(part / total) * 100}%`;

/**
 * The page to sign: a click puts the stamp there, and the arrow keys move
 * it. The box has the real place and size of the stamp.
 */
export default function StampPositionPicker({
    value,
    onChange,
    pdfPage,
    labelledBy,
}: StampPositionPickerProps) {
    const statusId = useId();
    const { preview, pageCount, pageNumber, pageExists, hasFailed, isLoading } =
        pdfPage;
    const size = preview ?? A4;
    const stamp = placeStamp(size, value);

    const placeAtClick = (event: MouseEvent<HTMLButtonElement>) => {
        // Enter and the space bar also click, but without a place.
        if (event.detail === 0) {
            return;
        }

        const area = event.currentTarget.getBoundingClientRect();

        onChange(
            positionAt(size, {
                x: ((event.clientX - area.left) / area.width) * size.width,
                y: ((area.bottom - event.clientY) / area.height) * size.height,
            }),
        );
    };

    const moveWithKeys = (event: KeyboardEvent) => {
        const move = KEY_MOVES[event.key];

        if (!move) {
            return;
        }

        event.preventDefault();
        onChange(
            positionAt(size, {
                x: stamp.x + STAMP.width / 2 + move[0],
                y: stamp.y + STAMP.height / 2 + move[1],
            }),
        );
    };

    const status = () => {
        if (hasFailed) {
            return 'No se pudo mostrar el PDF: puede estar dañado o protegido con contraseña.';
        }

        if (!pageExists) {
            return `La página ${pageNumber} no existe: el PDF tiene ${pageCount}.`;
        }

        return pageCount === null
            ? 'Abriendo el documento…'
            : `Página ${pageNumber} de ${pageCount}. Haz clic donde quieras el sello.`;
    };

    return (
        <div className="grid gap-2">
            <button
                type="button"
                onClick={placeAtClick}
                onKeyDown={moveWithKeys}
                aria-labelledby={labelledBy}
                aria-describedby={statusId}
                className={cn(
                    'relative block w-full cursor-crosshair overflow-hidden rounded-md bg-muted/40 shadow-xs ring-1 ring-border outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                    preview ? 'max-w-md' : 'max-w-52',
                )}
                style={{ aspectRatio: `${size.width} / ${size.height}` }}
            >
                {preview && (
                    <img
                        src={preview.image}
                        alt=""
                        draggable={false}
                        className={cn(
                            'absolute inset-0 size-full transition-opacity',
                            isLoading && 'opacity-50',
                        )}
                    />
                )}
                <span
                    data-slot="stamp-preview"
                    className="absolute rounded-sm bg-primary/20 ring-2 ring-primary transition-all"
                    style={{
                        left: percent(stamp.x, size.width),
                        bottom: percent(stamp.y, size.height),
                        width: percent(STAMP.width, size.width),
                        height: percent(STAMP.height, size.height),
                    }}
                />
                {isLoading && (
                    <Spinner className="absolute top-2 right-2 text-primary" />
                )}
            </button>
            <p
                id={statusId}
                className={cn(
                    'text-sm text-muted-foreground',
                    (hasFailed || !pageExists) && 'text-destructive',
                )}
                aria-live="polite"
            >
                {status()}
            </p>
        </div>
    );
}
