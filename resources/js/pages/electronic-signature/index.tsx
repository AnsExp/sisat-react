import { Head, setLayoutProps } from '@inertiajs/react';
import { Download, LockKeyhole, PenLine, TriangleAlert } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import StampPositionPicker from '@/components/signature/stamp-position-picker';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Field,
    FieldDescription,
    FieldLabel,
    FieldTitle,
} from '@/components/ui/field';
import { Input } from '@/components/ui/input';
import { Spinner } from '@/components/ui/spinner';
import { usePdfPage } from '@/hooks/use-pdf-page';
import { useStampPosition } from '@/hooks/use-stamp-position';
import {
    openCertificate,
    SignatureError,
} from '@/lib/electronic-signature/certificate';
import { signPdf } from '@/lib/electronic-signature/sign-pdf';
import { index as signatureIndex } from '@/routes/electronic-signature';

type SignedFile = {
    url: string;
    filename: string;
    holder: string;
    issuer: string;
    validTo: Date;
};

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'long' });

async function readFile(value: FormDataEntryValue | null): Promise<Uint8Array> {
    return value instanceof File
        ? new Uint8Array(await value.arrayBuffer())
        : new Uint8Array();
}

/**
 * Signs a PDF with the .p12 certificate of the user. It is not a form of the
 * server on purpose: the certificate and its password must not leave the
 * browser.
 */
export default function Index() {
    const [position, setPosition] = useStampPosition();
    const [file, setFile] = useState<File | null>(null);
    // What the user typed; null while the last page is used.
    const [pageText, setPageText] = useState<string | null>(null);
    const page = Number(pageText) || undefined;
    const pdfPage = usePdfPage(file, page);
    const { pageCount } = pdfPage;
    const [isSigning, setIsSigning] = useState(false);
    const [error, setError] = useState<string | null>(null);
    const [signed, setSigned] = useState<SignedFile | null>(null);

    setLayoutProps({
        breadcrumbs: [{ title: 'Firma electrónica', href: signatureIndex() }],
    });

    // Frees the memory of a signed file when another one takes its place.
    useEffect(() => {
        return () => {
            if (signed) {
                URL.revokeObjectURL(signed.url);
            }
        };
    }, [signed]);

    const sign = async (form: HTMLFormElement) => {
        const data = new FormData(form);
        const document = data.get('document') as File;

        const certificate = await openCertificate(
            await readFile(data.get('certificate')),
            data.get('password') as string,
        );
        const pdf = await signPdf(await readFile(document), certificate, {
            page,
            position,
            reason: (data.get('reason') as string).trim() || undefined,
            location: (data.get('location') as string).trim() || undefined,
        });

        setSigned({
            url: URL.createObjectURL(
                new Blob([pdf], { type: 'application/pdf' }),
            ),
            filename: document.name.replace(/(\.pdf)?$/i, '-firmado.pdf'),
            holder: certificate.holder,
            issuer: certificate.issuer,
            validTo: certificate.validTo,
        });
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        const form = event.currentTarget;

        setIsSigning(true);
        setError(null);
        setSigned(null);

        sign(form)
            .catch((reason: unknown) =>
                setError(
                    reason instanceof SignatureError
                        ? reason.message
                        : `No se pudo firmar el documento. Detalle: ${String(reason)}`,
                ),
            )
            .finally(() => {
                const password = form.elements.namedItem('password');

                if (password instanceof HTMLInputElement) {
                    password.value = '';
                }

                setIsSigning(false);
            });
    };

    return (
        <>
            <Head title="Firma electrónica" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Heading
                    title="Firma electrónica"
                    description="Firma un PDF con tu certificado"
                />

                <div className="grid items-start gap-4 lg:grid-cols-2">
                    <Card>
                        <CardHeader>
                            <CardTitle>Firmar un documento</CardTitle>
                            <CardDescription>
                                Usa únicamente tu propio certificado.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <form onSubmit={submit} className="grid gap-4">
                                <Field>
                                    <FieldLabel htmlFor="signature-document">
                                        Documento PDF
                                    </FieldLabel>
                                    <Input
                                        id="signature-document"
                                        name="document"
                                        type="file"
                                        accept=".pdf,application/pdf"
                                        onChange={(event) => {
                                            setFile(
                                                event.target.files?.[0] ?? null,
                                            );
                                            setPageText(null);
                                        }}
                                        required
                                    />
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="signature-certificate">
                                        Certificado
                                    </FieldLabel>
                                    <Input
                                        id="signature-certificate"
                                        name="certificate"
                                        type="file"
                                        accept=".p12,.pfx"
                                        required
                                    />
                                    <FieldDescription>
                                        Archivo .p12 o .pfx. Los token USB no
                                        funcionan aquí.
                                    </FieldDescription>
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="signature-password">
                                        Clave del certificado
                                    </FieldLabel>
                                    <Input
                                        id="signature-password"
                                        name="password"
                                        type="password"
                                        autoComplete="off"
                                        required
                                    />
                                </Field>
                                {file && (
                                    <Field>
                                        <FieldTitle id="signature-position">
                                            Posición del sello en la página
                                        </FieldTitle>
                                        <StampPositionPicker
                                            value={position}
                                            onChange={setPosition}
                                            pdfPage={pdfPage}
                                            labelledBy="signature-position"
                                        />
                                    </Field>
                                )}
                                {pageCount !== null && (
                                    <Field>
                                        <FieldLabel htmlFor="signature-page">
                                            Página del sello
                                        </FieldLabel>
                                        <Input
                                            id="signature-page"
                                            type="number"
                                            min={1}
                                            max={pageCount}
                                            value={pageText ?? pageCount}
                                            onChange={(event) =>
                                                setPageText(event.target.value)
                                            }
                                            onBlur={() =>
                                                setPageText(
                                                    (text) => text || null,
                                                )
                                            }
                                        />
                                    </Field>
                                )}
                                <Field>
                                    <FieldLabel htmlFor="signature-reason">
                                        Motivo (opcional)
                                    </FieldLabel>
                                    <Input
                                        id="signature-reason"
                                        name="reason"
                                        maxLength={150}
                                    />
                                </Field>
                                <Field>
                                    <FieldLabel htmlFor="signature-location">
                                        Localización (opcional)
                                    </FieldLabel>
                                    <Input
                                        id="signature-location"
                                        name="location"
                                        maxLength={100}
                                    />
                                </Field>
                                <Button type="submit" disabled={isSigning}>
                                    {isSigning ? <Spinner /> : <PenLine />}
                                    Firmar
                                </Button>
                            </form>
                        </CardContent>
                    </Card>

                    <div className="grid gap-4">
                        <Alert>
                            <LockKeyhole />
                            <AlertTitle>
                                Tu certificado no sale de esta computadora
                            </AlertTitle>
                            <AlertDescription>
                                El documento se firma en el navegador. Ni el
                                PDF, ni el certificado, ni la clave se envían o
                                se guardan en el sistema.
                            </AlertDescription>
                        </Alert>

                        {error && (
                            <Alert variant="destructive">
                                <TriangleAlert />
                                <AlertTitle>No se firmó</AlertTitle>
                                <AlertDescription>{error}</AlertDescription>
                            </Alert>
                        )}

                        {signed && (
                            <Card>
                                <CardHeader>
                                    <CardTitle>Documento firmado</CardTitle>
                                    <CardDescription>
                                        Descárgalo y verifícalo en FirmaEC.
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-4 text-sm">
                                    <dl className="grid gap-2">
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Firmante
                                            </dt>
                                            <dd>{signed.holder}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Emitido por
                                            </dt>
                                            <dd>{signed.issuer}</dd>
                                        </div>
                                        <div>
                                            <dt className="text-muted-foreground">
                                                Certificado vigente hasta
                                            </dt>
                                            <dd>
                                                {dateFormatter.format(
                                                    signed.validTo,
                                                )}
                                            </dd>
                                        </div>
                                    </dl>
                                    <Button asChild>
                                        <a
                                            href={signed.url}
                                            download={signed.filename}
                                        >
                                            <Download />
                                            Descargar {signed.filename}
                                        </a>
                                    </Button>
                                </CardContent>
                            </Card>
                        )}
                    </div>
                </div>
            </div>
        </>
    );
}
