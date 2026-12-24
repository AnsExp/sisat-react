import * as asn1js from 'asn1js';
import * as pkijs from 'pkijs';
import type { SigningCertificate } from './certificate';

const OID = {
    data: '1.2.840.113549.1.7.1',
    signedData: '1.2.840.113549.1.7.2',
    contentType: '1.2.840.113549.1.9.3',
    messageDigest: '1.2.840.113549.1.9.4',
    signingCertificateV2: '1.2.840.113549.1.9.16.2.47',
};

async function sha256(data: Uint8Array<ArrayBuffer>): Promise<ArrayBuffer> {
    return crypto.subtle.digest('SHA-256', data);
}

function readCertificate(der: Uint8Array<ArrayBuffer>): pkijs.Certificate {
    return pkijs.Certificate.fromBER(der.buffer);
}

/** Order of the elements of a SET in DER: by their encoded bytes. */
function compareBytes(a: ArrayBuffer, b: ArrayBuffer): number {
    const [left, right] = [new Uint8Array(a), new Uint8Array(b)];
    const index = left.findIndex((byte, i) => byte !== right[i]);

    return index === -1 ? 0 : left[index] - (right[index] ?? -1);
}

/**
 * The detached CMS signature of the data, as PAdES baseline B asks for: it
 * includes the hash of the certificate (signing-certificate-v2) and leaves
 * out the signing time, which goes in the PDF.
 */
export async function createSignature(
    data: Uint8Array<ArrayBuffer>,
    signer: SigningCertificate,
): Promise<Uint8Array> {
    const certificate = readCertificate(signer.certificate);
    const attributes = [
        new pkijs.Attribute({
            type: OID.contentType,
            values: [new asn1js.ObjectIdentifier({ value: OID.data })],
        }),
        new pkijs.Attribute({
            type: OID.messageDigest,
            values: [new asn1js.OctetString({ valueHex: await sha256(data) })],
        }),
        new pkijs.Attribute({
            type: OID.signingCertificateV2,
            values: [
                // SigningCertificateV2 > certs > ESSCertIDv2 > certHash
                new asn1js.Sequence({
                    value: [
                        new asn1js.Sequence({
                            value: [
                                new asn1js.Sequence({
                                    value: [
                                        new asn1js.OctetString({
                                            valueHex: await sha256(
                                                signer.certificate,
                                            ),
                                        }),
                                    ],
                                }),
                            ],
                        }),
                    ],
                }),
            ],
        }),
    ].sort((a, b) => compareBytes(a.toSchema().toBER(), b.toSchema().toBER()));

    const signedData = new pkijs.SignedData({
        version: 1,
        encapContentInfo: new pkijs.EncapsulatedContentInfo({
            eContentType: OID.data,
        }),
        signerInfos: [
            new pkijs.SignerInfo({
                version: 1,
                sid: new pkijs.IssuerAndSerialNumber({
                    issuer: certificate.issuer,
                    serialNumber: certificate.serialNumber,
                }),
                signedAttrs: new pkijs.SignedAndUnsignedAttributes({
                    type: 0,
                    attributes,
                }),
            }),
        ],
        certificates: [certificate, ...signer.chain.map(readCertificate)],
    });
    await signedData.sign(signer.privateKey, 0, 'SHA-256', data.buffer);

    return new Uint8Array(
        new pkijs.ContentInfo({
            contentType: OID.signedData,
            content: signedData.toSchema(true),
        })
            .toSchema()
            .toBER(),
    );
}
