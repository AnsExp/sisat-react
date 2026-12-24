import {
    StandardFonts,
    beginText,
    endText,
    fill,
    moveText,
    rectangle,
    setFillingGrayscaleColor,
    setFontAndSize,
    showText,
} from 'pdf-lib';
import type { PDFDocument, PDFFont, PDFOperator, PDFRef } from 'pdf-lib';
import qrcode from 'qrcode-generator';

/** Size of the visible stamp, in points. */
export const STAMP = { width: 212, height: 64 };

const QR_SIZE = 64;
const TEXT_X = QR_SIZE + 4;
const SMALL_SIZE = 6;
const NAME_SIZE = 10;
const NAME_MIN_SIZE = 6;
const NAME_MAX_LINES = 3;

export type StampData = {
    holder: string;
    reason?: string;
    location?: string;
    date: Date;
};

/** The date with the time zone of the computer: 2026-12-24T11:50:17.077-05:00 */
function isoWithZone(date: Date): string {
    const offset = -date.getTimezoneOffset();
    const two = (value: number) => String(value).padStart(2, '0');
    const local = new Date(date.getTime() + offset * 60_000).toISOString();
    const minutes = Math.abs(offset);

    return `${local.slice(0, -1)}${offset < 0 ? '-' : '+'}${two(Math.trunc(minutes / 60))}:${two(minutes % 60)}`;
}

/**
 * The text of the QR code, with the lines people in Ecuador know from the
 * stamp of FirmaEC. The last one says the program that really signed.
 */
function qrText({ holder, reason, location, date }: StampData): string {
    return [
        `FIRMADO POR: ${holder}`,
        `RAZON: ${reason ?? ''}`,
        `LOCALIZACION: ${location ?? ''}`,
        `FECHA: ${isoWithZone(date)}`,
        'VALIDAR CON: https://www.firmadigital.gob.ec',
        'Firmado digitalmente con SISAT',
    ].join('\n');
}

function drawQr(text: string): PDFOperator[] {
    const code = qrcode(0, 'L');
    // One character per byte, so the accents are read as UTF-8.
    code.addData(
        String.fromCharCode(...new TextEncoder().encode(text)),
        'Byte',
    );
    code.make();

    const count = code.getModuleCount();
    // Two modules of white around, so it is read on any background.
    const size = QR_SIZE / (count + 4);
    const operators = [
        setFillingGrayscaleColor(1),
        rectangle(0, STAMP.height - QR_SIZE, QR_SIZE, QR_SIZE),
        fill(),
        setFillingGrayscaleColor(0),
    ];

    for (let row = 0; row < count; row++) {
        for (let start = 0; start < count; start++) {
            let end = start;

            while (end < count && code.isDark(row, end)) {
                end++;
            }

            if (end > start) {
                operators.push(
                    rectangle(
                        (start + 2) * size,
                        STAMP.height - (row + 3) * size,
                        (end - start) * size,
                        size,
                    ),
                );
                start = end;
            }
        }
    }

    return [...operators, fill()];
}

/** The text without the characters the font does not have. */
function writable(text: string, font: PDFFont): string {
    const supported = new Set(font.getCharacterSet());

    return Array.from(text.normalize('NFC'))
        .filter((char) => supported.has(char.codePointAt(0)!))
        .join('');
}

function wrap(text: string, fits: (line: string) => boolean): string[] {
    return text.split(/\s+/).reduce<string[]>((lines, word) => {
        const last = lines.at(-1);
        const joined = `${last} ${word}`;

        return last !== undefined && fits(joined)
            ? [...lines.slice(0, -1), joined]
            : [...lines, word];
    }, []);
}

/** The name in the largest size that fits in the space it has. */
function fitName(
    name: string,
    font: PDFFont,
): { size: number; lines: string[] } {
    const width = STAMP.width - TEXT_X;

    for (let size = NAME_SIZE; ; size -= 0.5) {
        const fits = (line: string) =>
            font.widthOfTextAtSize(line, size) <= width;
        const lines = wrap(name, fits);

        if (
            size <= NAME_MIN_SIZE ||
            (lines.length <= NAME_MAX_LINES && lines.every(fits))
        ) {
            return { size, lines: lines.slice(0, NAME_MAX_LINES) };
        }
    }
}

/**
 * The visible stamp, as people in Ecuador are used to: a QR code and, on its
 * right, the name of the signer in bold.
 */
export async function drawStamp(
    document: PDFDocument,
    data: StampData,
): Promise<PDFRef> {
    const regular = await document.embedFont(StandardFonts.Courier);
    const bold = await document.embedFont(StandardFonts.CourierBold);
    const name = fitName(writable(data.holder, bold), bold);

    const lines = [
        ...[
            'Validar únicamente en FirmaEC.',
            'Firmado electrónicamente por:',
        ].map((text) => ({ text, font: regular, key: 'F1', size: SMALL_SIZE })),
        ...name.lines.map((text) => ({
            text,
            font: bold,
            key: 'F2',
            size: name.size,
        })),
    ];
    const lineHeight = 1.2;
    const textHeight = lines.reduce(
        (height, { size }) => height + size * lineHeight,
        0,
    );
    let y = (STAMP.height + textHeight) / 2;

    const text = lines.flatMap(({ text, font, key, size }) => {
        y -= size * lineHeight;

        return [
            beginText(),
            setFontAndSize(key, size),
            moveText(TEXT_X, y + size * 0.25),
            showText(font.encodeText(text)),
            endText(),
        ];
    });

    return document.context.register(
        document.context.formXObject([...drawQr(qrText(data)), ...text], {
            BBox: [0, 0, STAMP.width, STAMP.height],
            Resources: { Font: { F1: regular.ref, F2: bold.ref } },
        }),
    );
}
