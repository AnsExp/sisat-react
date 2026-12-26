import type { PDFDocumentProxy } from 'pdfjs-dist';
import type { PageSize } from './stamp-placement';

export type PagePreview = PageSize & {
    /** The page as a data URL. */
    image: string;
};

/** Width of the image, enough for a sharp preview. */
const IMAGE_WIDTH = 1000;

/** PDF.js is heavy: it is only loaded when a document is chosen. */
async function loadPdfJs() {
    const [pdfjs, worker, jbig2, openjpeg] = await Promise.all([
        // The legacy build also works in browsers that are not the latest.
        import('pdfjs-dist/legacy/build/pdf.mjs'),
        import('pdfjs-dist/legacy/build/pdf.worker.min.mjs?raw'),
        import('pdfjs-dist/wasm/jbig2.wasm?url'),
        import('pdfjs-dist/wasm/openjpeg.wasm?url'),
    ]);

    // From its text, because some servers do not serve .mjs as JavaScript.
    if (!pdfjs.GlobalWorkerOptions.workerSrc) {
        pdfjs.GlobalWorkerOptions.workerSrc = URL.createObjectURL(
            new Blob([worker.default], { type: 'text/javascript' }),
        );
    }

    // Decoders of the images of some scanned documents.
    const decoders: Record<string, string> = {
        'jbig2.wasm': jbig2.default,
        'openjpeg.wasm': openjpeg.default,
    };

    class DecoderFactory {
        async fetch({ filename }: { filename: string }): Promise<Uint8Array> {
            if (!decoders[filename]) {
                throw new Error(`${filename} is not available.`);
            }

            const response = await fetch(decoders[filename]);

            return new Uint8Array(await response.arrayBuffer());
        }
    }

    return { pdfjs, DecoderFactory };
}

/** Opens the PDF in the browser; it is not sent to the server. */
export async function openPdf(file: File): Promise<PDFDocumentProxy> {
    const [{ pdfjs, DecoderFactory }, data] = await Promise.all([
        loadPdfJs(),
        file.arrayBuffer(),
    ]);

    return pdfjs.getDocument({
        data,
        BinaryDataFactory: DecoderFactory,
        useWorkerFetch: false,
        disableWorkerRendering: true,
    }).promise;
}

/** Draws a page, from 1, as it is seen: already turned if the PDF says so. */
export async function drawPage(
    pdf: PDFDocumentProxy,
    pageNumber: number,
): Promise<PagePreview> {
    const page = await pdf.getPage(pageNumber);
    const [left, bottom, right, top] = page.view;
    const isTurned = page.rotate % 180 !== 0;
    const width = isTurned ? top - bottom : right - left;
    const height = isTurned ? right - left : top - bottom;

    const viewport = page.getViewport({
        scale: IMAGE_WIDTH / page.getViewport({ scale: 1 }).width,
    });
    const canvas = document.createElement('canvas');
    canvas.width = Math.round(viewport.width);
    canvas.height = Math.round(viewport.height);

    await page.render({ canvas, viewport }).promise;

    return { image: canvas.toDataURL('image/jpeg', 0.85), width, height };
}
