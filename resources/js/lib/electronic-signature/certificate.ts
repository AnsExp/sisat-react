import forge from 'node-forge';

/*
 * node-forge gives the password to PBKDF2 as it is, but the current .p12 files
 * expect it in UTF-8: without this, the ones with accents or ñ do not open.
 */
const pkcs5 = forge.pkcs5 as {
    pbkdf2: (password: string, ...rest: unknown[]) => string;
};
const pbkdf2 = pkcs5.pbkdf2;
pkcs5.pbkdf2 = (password, ...rest) =>
    pbkdf2(forge.util.encodeUtf8(password), ...rest);

/** What is needed to sign, taken from a .p12 file. It never leaves the browser. */
export type SigningCertificate = {
    holder: string;
    issuer: string;
    validFrom: Date;
    validTo: Date;
    /** Certificate of the signer, in DER. */
    certificate: Uint8Array<ArrayBuffer>;
    /** The other certificates of the file (the ones of the issuer), in DER. */
    chain: Uint8Array<ArrayBuffer>[];
    privateKey: CryptoKey;
};

/** An error whose message can be shown to the user as it is. */
export class SignatureError extends Error {}

const dateFormatter = new Intl.DateTimeFormat('es', { dateStyle: 'long' });

function toBytes(binary: string): Uint8Array<ArrayBuffer> {
    return Uint8Array.from(binary, (char) => char.charCodeAt(0));
}

function toDer(value: forge.asn1.Asn1): Uint8Array<ArrayBuffer> {
    return toBytes(forge.asn1.toDer(value).getBytes());
}

function openFile(file: Uint8Array, password: string): forge.pkcs12.Pkcs12Pfx {
    let content: forge.asn1.Asn1;

    try {
        content = forge.asn1.fromDer(
            forge.util.createBuffer(forge.util.binary.raw.encode(file)),
        );
    } catch {
        throw new SignatureError(
            'El archivo no es un certificado .p12 o .pfx válido.',
        );
    }

    try {
        return forge.pkcs12.pkcs12FromAsn1(content, false, password);
    } catch {
        throw new SignatureError(
            'No se pudo abrir el certificado: revisa la clave.',
        );
    }
}

/** A name of the certificate (UTF-8), or its organization without one. */
function nameOf(entity: { getField: (name: string) => unknown }): string {
    const field = (entity.getField('CN') ?? entity.getField('O')) as {
        value?: string;
    } | null;
    const value = field?.value ?? '';

    try {
        return forge.util.decodeUtf8(value);
    } catch {
        return value;
    }
}

/** Whether the certificate is meant to sign documents, not only to encrypt. */
function canSign(certificate: forge.pki.Certificate): boolean {
    const usage = certificate.getExtension('keyUsage') as {
        digitalSignature?: boolean;
        nonRepudiation?: boolean;
    } | null;

    return !usage || !!(usage.digitalSignature || usage.nonRepudiation);
}

/**
 * Opens a .p12 file with its password and takes the certificate that signs.
 */
export async function openCertificate(
    file: Uint8Array,
    password: string,
): Promise<SigningCertificate> {
    const p12 = openFile(file, password);
    const bagsOf = (type: string) => p12.getBags({ bagType: type })[type] ?? [];
    const { pkcs8ShroudedKeyBag, keyBag, certBag } = forge.pki.oids;

    const keys = [...bagsOf(pkcs8ShroudedKeyBag), ...bagsOf(keyBag)].flatMap(
        ({ key }) => (key ? [key as forge.pki.rsa.PrivateKey] : []),
    );
    const certificates = bagsOf(certBag).flatMap(({ cert }) =>
        cert ? [cert] : [],
    );

    const now = new Date();
    const isCurrent = ({ validity }: forge.pki.Certificate) =>
        validity.notBefore <= now && now <= validity.notAfter;
    // The file may hold several: one to sign and another one to encrypt.
    const candidates = certificates
        .flatMap((certificate) => {
            const { n } = certificate.publicKey as forge.pki.rsa.PublicKey;
            const key = keys.find((key) => key.n.equals(n));

            return key && canSign(certificate) ? [{ certificate, key }] : [];
        })
        .sort(
            (a, b) =>
                Number(isCurrent(b.certificate)) -
                Number(isCurrent(a.certificate)),
        );

    if (candidates.length === 0) {
        throw new SignatureError(
            'El archivo no tiene un certificado RSA que sirva para firmar.',
        );
    }

    const { certificate, key } = candidates[0];

    const { notBefore, notAfter } = certificate.validity;

    if (notAfter < now) {
        throw new SignatureError(
            `El certificado caducó el ${dateFormatter.format(notAfter)}. Renuévalo con la entidad que lo emitió para poder firmar.`,
        );
    }

    if (notBefore > now) {
        throw new SignatureError(
            `El certificado será válido desde el ${dateFormatter.format(notBefore)}. Revisa también la fecha de esta computadora.`,
        );
    }

    const der = (cert: forge.pki.Certificate) =>
        toDer(forge.pki.certificateToAsn1(cert));

    return {
        holder: nameOf(certificate.subject),
        issuer: nameOf(certificate.issuer),
        validFrom: certificate.validity.notBefore,
        validTo: certificate.validity.notAfter,
        certificate: der(certificate),
        chain: certificates.filter((other) => other !== certificate).map(der),
        privateKey: await crypto.subtle.importKey(
            'pkcs8',
            toDer(forge.pki.wrapRsaPrivateKey(forge.pki.privateKeyToAsn1(key))),
            { name: 'RSASSA-PKCS1-v1_5', hash: 'SHA-256' },
            false,
            ['sign'],
        ),
    };
}
