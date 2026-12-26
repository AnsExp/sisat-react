import type { PDFDocumentProxy } from 'pdfjs-dist';
import { useEffect, useState } from 'react';
import { drawPage, openPdf } from '@/lib/electronic-signature/pdf-preview';
import type { PagePreview } from '@/lib/electronic-signature/pdf-preview';

type Opened = { file: File; pdf: PDFDocumentProxy | null };

type Drawn = {
    pdf: PDFDocumentProxy;
    pageNumber: number;
    preview: PagePreview | null;
};

export type PdfPage = ReturnType<typeof usePdfPage>;

/** The image of a page of the PDF; the last one when no page is given. */
export function usePdfPage(file: File | null, page?: number) {
    const [opened, setOpened] = useState<Opened | null>(null);
    const [drawn, setDrawn] = useState<Drawn | null>(null);

    // What belongs to a file or page chosen before is ignored.
    const current = opened?.file === file ? opened : null;
    const pdf = current?.pdf ?? null;
    const pageCount = pdf?.numPages ?? null;
    const pageNumber = page ?? pageCount;
    const pageExists =
        pageCount === null ||
        (Number.isInteger(pageNumber) &&
            pageNumber! >= 1 &&
            pageNumber! <= pageCount);

    useEffect(() => {
        if (!file) {
            return;
        }

        let isCurrent = true;
        const opening = openPdf(file);

        opening
            .then((pdf) => isCurrent && setOpened({ file, pdf }))
            .catch(() => isCurrent && setOpened({ file, pdf: null }));

        return () => {
            isCurrent = false;
            opening.then((pdf) => pdf.loadingTask.destroy()).catch(() => {});
        };
    }, [file]);

    useEffect(() => {
        if (!pdf || pageNumber === null || !pageExists) {
            return;
        }

        let isCurrent = true;

        void drawPage(pdf, pageNumber)
            .catch(() => null)
            .then(
                (preview) =>
                    isCurrent && setDrawn({ pdf, pageNumber, preview }),
            );

        return () => {
            isCurrent = false;
        };
    }, [pdf, pageNumber, pageExists]);

    const isDrawn = drawn?.pdf === pdf && drawn?.pageNumber === pageNumber;
    const hasFailed =
        current !== null && (!pdf || (isDrawn && !drawn?.preview));

    return {
        // The previous page stays while the next one is being drawn.
        preview: pdf && pageExists && drawn?.pdf === pdf ? drawn.preview : null,
        pageCount,
        pageNumber,
        pageExists,
        hasFailed,
        isLoading: file !== null && !hasFailed && pageExists && !isDrawn,
    };
}
