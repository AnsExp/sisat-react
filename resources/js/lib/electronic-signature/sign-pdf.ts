import {
    PDFArray,
    PDFDict,
    PDFDocument,
    PDFHexString,
    PDFName,
    PDFNumber,
    PDFString,
} from 'pdf-lib';
import type { PDFPage } from 'pdf-lib';
import { SignatureError } from './certificate';
import type { SigningCertificate } from './certificate';
import { createSignature } from './cms';
import { drawStamp } from './stamp';
import { placeStamp, STAMP } from './stamp-placement';
import type { StampPosition } from './stamp-placement';

export type SignOptions = {
    /** Page of the visible stamp, from 1. The last one by default. */
    page?: number;
    position: StampPosition;
    reason?: string;
    location?: string;
};

/** Bytes reserved in the PDF for the signature and its certificates. */
const SIGNATURE_BYTES = 16_384;

/** Placeholder of the ranges, as wide as the largest value they can take. */
const RANGE_PLACEHOLDER = 9_999_999_999;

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

/** Degrees the page is turned clockwise when it is shown: 0, 90, 180 or 270. */
function pageRotation(page: PDFPage): number {
    return ((page.getRotation().angle % 360) + 360) % 360;
}

/**
 * The place of the stamp in the coordinates of the PDF, which are those of
 * the page before turning it.
 */
function stampRectangle(page: PDFPage, position: StampPosition): number[] {
    const box = page.getCropBox();
    const rotation = pageRotation(page);
    const isTurned = rotation % 180 !== 0;
    const { x, y } = placeStamp(
        {
            width: isTurned ? box.height : box.width,
            height: isTurned ? box.width : box.height,
        },
        position,
    );
    const right = x + STAMP.width;
    const top = y + STAMP.height;

    const [x1, y1, x2, y2] =
        rotation === 90
            ? [box.width - top, x, box.width - y, right]
            : rotation === 180
              ? [
                    box.width - right,
                    box.height - top,
                    box.width - x,
                    box.height - y,
                ]
              : rotation === 270
                ? [y, box.height - right, top, box.height - x]
                : [x, y, right, top];

    return [box.x + x1, box.y + y1, box.x + x2, box.y + y2];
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
    { page: pageNumber, position, reason, location }: SignOptions,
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
    const stamp = await drawStamp(document, {
        holder: signer.holder,
        reason,
        location,
        date: now,
        rotation: pageRotation(page),
    });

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

    if (location) {
        signature.set(PDFName.of('Location'), PDFHexString.fromText(location));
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
