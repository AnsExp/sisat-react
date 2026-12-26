import {
    beginText,
    endText,
    fill,
    moveText,
    rectangle,
    setFillingGrayscaleColor,
    setFontAndSize,
    setLineWidth,
    setTextRenderingMode,
    showText,
    TextRenderingMode,
} from 'pdf-lib';
import type { PDFDocument, PDFFont, PDFOperator, PDFRef } from 'pdf-lib';
import qrcode from 'qrcode-generator';
import { embedStampFont } from './stamp-font';
import { STAMP } from './stamp-placement';

const QR_SIZE = STAMP.height;
const TEXT_X = QR_SIZE + 3;
const SMALL_SIZE = 3.8;
const NAME_SIZE = 6;
const NAME_MIN_SIZE = 4;
/** Outline of the name, to make the bold letter a black one. */
const NAME_STROKE = 0.03;
const LINE_HEIGHT = 1;
const NAME_MAX_LINES = 3;

export type StampData = {
    holder: string;
    reason?: string;
    location?: string;
    date: Date;
    /** Degrees the page is turned: 0, 90, 180 or 270. */
    rotation: number;
};

/** Turns the stamp against the page, so it is always read upright. */
const UPRIGHT: Record<number, number[]> = {
    0: [1, 0, 0, 1, 0, 0],
    90: [0, 1, -1, 0, 0, 0],
    180: [-1, 0, 0, -1, 0, 0],
    270: [0, -1, 1, 0, 0, 0],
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
        'Firmado digitalmente con SISAT - SEGSA S.A.S.',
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
    const regular = await embedStampFont(document);
    const bold = await embedStampFont(document, true);
    const name = fitName(writable(data.holder, bold.metrics), bold.metrics);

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
    const textHeight = lines.reduce(
        (height, { size }) => height + size * LINE_HEIGHT,
        0,
    );
    let y = (STAMP.height + textHeight) / 2;

    const text = lines.flatMap(({ text, font, key, size }) => {
        y -= size * LINE_HEIGHT;

        return [
            beginText(),
            setFontAndSize(key, size),
            ...(key === 'F2'
                ? [
                      setTextRenderingMode(TextRenderingMode.FillAndOutline),
                      setLineWidth(size * NAME_STROKE),
                  ]
                : []),
            moveText(TEXT_X, y + size * 0.25),
            showText(font.metrics.encodeText(text)),
            endText(),
        ];
    });

    return document.context.register(
        document.context.formXObject([...drawQr(qrText(data)), ...text], {
            BBox: [0, 0, STAMP.width, STAMP.height],
            Matrix: UPRIGHT[data.rotation] ?? UPRIGHT[0],
            Resources: { Font: { F1: regular.ref, F2: bold.ref } },
        }),
    );
}
