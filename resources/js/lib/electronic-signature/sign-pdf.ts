import {
    PDFArray,
    PDFDict,
    PDFDocument,
    PDFHexString,
    PDFName,
    PDFNumber,
    PDFString,
    StandardFonts,
    beginText,
    endText,
    moveText,
    rectangle,
    setFontAndSize,
    setLineWidth,
    setStrokingGrayscaleColor,
    showText,
    stroke,
} from 'pdf-lib';
import type { PDFFont, PDFPage, PDFRef } from 'pdf-lib';
import { SignatureError } from './certificate';
import type { SigningCertificate } from './certificate';
import { createSignature } from './cms';

export const stampPositions = {
    'bottom-left': 'Abajo a la izquierda',
    'bottom-right': 'Abajo a la derecha',
    'top-left': 'Arriba a la izquierda',
    'top-right': 'Arriba a la derecha',
} as const;

export type StampPosition = keyof typeof stampPositions;

export type SignOptions = {
    /** Page of the visible stamp, from 1. The last one by default. */
    page?: number;
    position: StampPosition;
    reason?: string;
};

/** Bytes reserved in the PDF for the signature and its certificates. */
const SIGNATURE_BYTES = 16_384;

/** Placeholder of the ranges, as wide as the largest value they can take. */
const RANGE_PLACEHOLDER = 9_999_999_999;

const STAMP = { width: 210, height: 52, margin: 36, padding: 8, fontSize: 8 };

/** A date as PDF writes it, with the time zone: D:20261224120000-05'00' */
function pdfDate(date: Date): string {
    const two = (value: number) => String(Math.abs(value)).padStart(2, '0');
    const offset = -date.getTimezoneOffset();
    const zone = `${offset < 0 ? '-' : '+'}${two(Math.trunc(offset / 60))}'${two(offset % 60)}'`;

    return `D:${date.getFullYear()}${two(date.getMonth() + 1)}${two(date.getDate())}${two(date.getHours())}${two(date.getMinutes())}${two(date.getSeconds())}${zone}`;
}

function isSigned(document: PDFDocument): boolean {
    return document.context
        .enumerateIndirectObjects()
        .some(
            ([, object]) =>
                object instanceof PDFDict &&
                object.has(PDFName.of('ByteRange')),
        );
}

/** The text without what the font of the stamp cannot write, cut to fit. */
function fitText(text: string, font: PDFFont): string {
    const supported = new Set(font.getCharacterSet());
    let line = Array.from(text.normalize('NFC'))
        .filter((char) => supported.has(char.codePointAt(0)!))
        .join('');

    while (
        font.widthOfTextAtSize(line, STAMP.fontSize) >
        STAMP.width - STAMP.padding * 2
    ) {
        line = line.slice(0, -1);
    }

    return line;
}

function drawStamp(
    document: PDFDocument,
    font: PDFFont,
    lines: string[],
): PDFRef {
    const lineHeight = STAMP.fontSize + 4;

    return document.context.register(
        document.context.formXObject(
            [
                setStrokingGrayscaleColor(0.6),
                setLineWidth(0.5),
                rectangle(0.5, 0.5, STAMP.width - 1, STAMP.height - 1),
                stroke(),
                ...lines.flatMap((line, index) => [
                    beginText(),
                    setFontAndSize('F1', STAMP.fontSize),
                    moveText(
                        STAMP.padding,
                        STAMP.height - 14 - index * lineHeight,
                    ),
                    showText(font.encodeText(fitText(line, font))),
                    endText(),
                ]),
            ],
            {
                BBox: [0, 0, STAMP.width, STAMP.height],
                Resources: { Font: { F1: font.ref } },
            },
        ),
    );
}

function stampRectangle(page: PDFPage, position: StampPosition): number[] {
    const box = page.getCropBox();
    const x = position.endsWith('left')
        ? box.x + STAMP.margin
        : box.x + box.width - STAMP.margin - STAMP.width;
    const y = position.startsWith('bottom')
        ? box.y + STAMP.margin
        : box.y + box.height - STAMP.margin - STAMP.height;

    return [x, y, x + STAMP.width, y + STAMP.height];
}

function lastIndexOf(bytes: Uint8Array, text: string): number {
    const pattern = new TextEncoder().encode(text);

    for (let start = bytes.length - pattern.length; start >= 0; start--) {
        if (pattern.every((byte, i) => bytes[start + i] === byte)) {
            return start;
        }
    }

    throw new Error(`"${text}" is not in the PDF.`);
}

/**
 * Signs the PDF in PAdES format (baseline B) and returns the signed file.
 * Everything happens in the browser: neither the document nor the
 * certificate is sent to the server.
 */
export async function signPdf(
    file: Uint8Array,
    signer: SigningCertificate,
    { page: pageNumber, position, reason }: SignOptions,
): Promise<Uint8Array<ArrayBuffer>> {
    let document: PDFDocument;

    try {
        document = await PDFDocument.load(file, { updateMetadata: false });
    } catch {
        throw new SignatureError(
            'No se pudo leer el PDF: está dañado o protegido con contraseña.',
        );
    }

    // The file is written again, which would break the previous signatures.
    if (isSigned(document)) {
        throw new SignatureError(
            'El PDF ya tiene una firma. Por ahora solo se puede firmar una vez.',
        );
    }

    const pages = document.getPages();
    const page = pages[(pageNumber ?? pages.length) - 1];

    if (!page) {
        throw new SignatureError(
            `La página del sello no existe: el PDF tiene ${pages.length}.`,
        );
    }

    const { context } = document;
    const now = new Date();
    const font = await document.embedFont(StandardFonts.Helvetica);
    const stamp = drawStamp(document, font, [
        'Firmado electrónicamente por:',
        signer.holder,
        `Fecha: ${now.toLocaleString('es-EC')}`,
    ]);

    const signature = context.obj({
        Type: 'Sig',
        Filter: 'Adobe.PPKLite',
        SubFilter: 'ETSI.CAdES.detached',
        ByteRange: [0, RANGE_PLACEHOLDER, RANGE_PLACEHOLDER, RANGE_PLACEHOLDER],
        Contents: PDFHexString.of('0'.repeat(SIGNATURE_BYTES * 2)),
        M: PDFString.of(pdfDate(now)),
        Name: PDFHexString.fromText(signer.holder),
    });

    if (reason) {
        signature.set(PDFName.of('Reason'), PDFHexString.fromText(reason));
    }

    const field = context.register(
        context.obj({
            Type: 'Annot',
            Subtype: 'Widget',
            FT: 'Sig',
            T: PDFString.of(`Firma-${now.getTime()}`),
            V: context.register(signature),
            Rect: stampRectangle(page, position),
            F: 132, // Printed and locked.
            P: page.ref,
            AP: { N: stamp },
        }),
    );
    page.node.addAnnot(field);

    const form = document.catalog.getOrCreateAcroForm();
    form.addField(field);
    // The document has signatures and only accepts added changes.
    form.dict.set(PDFName.of('SigFlags'), PDFNumber.of(3));

    const pdf = new Uint8Array(
        await document.save({
            useObjectStreams: false,
            updateFieldAppearances: false,
            addDefaultPage: false,
        }),
    );

    return fillSignature(pdf, signer);
}

/** Signs everything but the space reserved for the signature, and fills it. */
async function fillSignature(
    pdf: Uint8Array<ArrayBuffer>,
    signer: SigningCertificate,
): Promise<Uint8Array<ArrayBuffer>> {
    const write = (text: string, at: number) =>
        pdf.set(new TextEncoder().encode(text), at);

    const start = lastIndexOf(pdf, `<${'0'.repeat(SIGNATURE_BYTES * 2)}>`);
    const end = start + SIGNATURE_BYTES * 2 + 2;

    const placeholder = PDFArray.withContext(
        (await PDFDocument.create()).context,
    );
    [0, ...Array<number>(3).fill(RANGE_PLACEHOLDER)].forEach((value) =>
        placeholder.push(PDFNumber.of(value)),
    );
    const range = placeholder.toString();
    write(
        `[ 0 ${start} ${end} ${pdf.length - end} ]`.padEnd(range.length),
        lastIndexOf(pdf, range),
    );

    const signed = new Uint8Array(pdf.length - (end - start));
    signed.set(pdf.subarray(0, start));
    signed.set(pdf.subarray(end), start);
    const signature = await createSignature(signed, signer);

    if (signature.length > SIGNATURE_BYTES) {
        throw new SignatureError(
            'El certificado es demasiado grande para el espacio reservado.',
        );
    }

    write(
        Array.from(signature, (byte) =>
            byte.toString(16).padStart(2, '0'),
        ).join(''),
        start + 1,
    );

    return pdf;
}
