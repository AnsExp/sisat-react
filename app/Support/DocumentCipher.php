<?php

namespace App\Support;

use RuntimeException;

/**
 * Encrypts the document files with AES-256-GCM and the DOCUMENT_KEY, which is
 * apart from APP_KEY so either can change without the other.
 *
 * An encrypted file is: header | nonce | tag | ciphertext. The tag proves that
 * nobody changed the file, nor replaced it with the one of another path: moving
 * a file means encrypting it again. Losing the key means losing the documents.
 */
class DocumentCipher
{
    private const CIPHER = 'aes-256-gcm';

    /** Marks our files; the last byte is the version of the format. */
    private const HEADER = "SISATDOC\x01";

    private const NONCE_LENGTH = 12;

    private const TAG_LENGTH = 16;

    public static function encrypt(string $content, string $filepath): string
    {
        // A nonce must never repeat with the same key: always a new random one.
        $nonce = random_bytes(self::NONCE_LENGTH);
        $ciphertext = openssl_encrypt(
            $content, self::CIPHER, self::key(), OPENSSL_RAW_DATA, $nonce, $tag, self::HEADER.$filepath, self::TAG_LENGTH,
        );

        if ($ciphertext === false) {
            throw new RuntimeException('The document could not be encrypted.');
        }

        return self::HEADER.$nonce.$tag.$ciphertext;
    }

    /**
     * @throws RuntimeException when the file is not encrypted, was changed, belongs to another path or the key is another one.
     */
    public static function decrypt(string $file, string $filepath): string
    {
        $start = strlen(self::HEADER);
        $nonce = substr($file, $start, self::NONCE_LENGTH);
        $tag = substr($file, $start + self::NONCE_LENGTH, self::TAG_LENGTH);

        // PHP accepts shorter tags, which are easier to forge.
        if (! str_starts_with($file, self::HEADER) || strlen($tag) !== self::TAG_LENGTH) {
            throw new RuntimeException('The file is not an encrypted document.');
        }

        $content = openssl_decrypt(
            substr($file, $start + self::NONCE_LENGTH + self::TAG_LENGTH),
            self::CIPHER, self::key(), OPENSSL_RAW_DATA, $nonce, $tag, self::HEADER.$filepath,
        );

        if ($content === false) {
            throw new RuntimeException('The document could not be decrypted: it was changed, moved or DOCUMENT_KEY is not the one it was saved with.');
        }

        return $content;
    }

    private static function key(): string
    {
        $key = base64_decode(str_replace('base64:', '', (string) config('app.document_key')), true);

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('DOCUMENT_KEY is missing or is not a 32 byte key in base64.');
        }

        return $key;
    }
}
