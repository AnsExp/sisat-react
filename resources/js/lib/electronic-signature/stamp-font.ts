import { StandardFonts } from 'pdf-lib';
import type { PDFDocument, PDFFont, PDFRef } from 'pdf-lib';
import boldUrl from 'pdfjs-dist/standard_fonts/FoxitFixedBold.pfb?url';
import regularUrl from 'pdfjs-dist/standard_fonts/FoxitFixed.pfb?url';

export type StampFont = {
    /** The font of the PDF. */
    ref: PDFRef;
    /** Courier, with the same widths, to measure and encode the text. */
    metrics: PDFFont;
};

/** Every letter of a typewriter has the same width. */
const LETTER_WIDTH = 600;

const FIRST_CHAR = 32;
const LAST_CHAR = 255;

/**
 * The typewriter letter of the stamp. It goes inside the PDF: Courier by its
 * name alone is replaced by each viewer with whatever font it has.
 */
export async function embedStampFont(
    document: PDFDocument,
    isBold = false,
): Promise<StampFont> {
    const { context } = document;
    const [response, metrics] = await Promise.all([
        fetch(isBold ? boldUrl : regularUrl),
        document.embedFont(
            isBold ? StandardFonts.CourierBold : StandardFonts.Courier,
        ),
    ]);

    if (!response.ok) {
        throw new Error('The font of the stamp could not be loaded.');
    }

    const name = isBold ? 'SISATS+FixedBold' : 'SISATS+Fixed';
    // The files are .pfb only by name: inside they are compact fonts (CFF).
    const file = context.register(
        context.flateStream(new Uint8Array(await response.arrayBuffer()), {
            Subtype: 'Type1C',
        }),
    );
    const descriptor = context.register(
        context.obj({
            Type: 'FontDescriptor',
            FontName: name,
            Flags: 33, // Fixed width, Latin letters.
            FontBBox: [-100, -250, 750, 850],
            ItalicAngle: 0,
            Ascent: 629,
            Descent: -157,
            CapHeight: 562,
            StemV: isBold ? 106 : 51,
            FontFile3: file,
        }),
    );

    return {
        metrics,
        ref: context.register(
            context.obj({
                Type: 'Font',
                Subtype: 'Type1',
                BaseFont: name,
                Encoding: 'WinAnsiEncoding',
                FirstChar: FIRST_CHAR,
                LastChar: LAST_CHAR,
                Widths: Array<number>(LAST_CHAR - FIRST_CHAR + 1).fill(
                    LETTER_WIDTH,
                ),
                FontDescriptor: descriptor,
            }),
        ),
    };
}
