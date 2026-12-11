<?php
/**
 * This file is part of Defalto – a CRM software developed by IT-Solutions4You s.r.o.
 *
 * (c) IT-Solutions4You s.r.o
 *
 * This file is licensed under the GNU AGPL v3 License.
 * See LICENSE-AGPLv3.txt for more details.
 */

/**
 * Encrypts secrets stored in the database (for example API keys of a payment gateway) with AES-256-GCM and a key
 * derived from $application_unique_key. A stored value is "v1:" + base64(iv . tag . ciphertext); it can be read
 * only by the same installation.
 */
class Core_Secret_Helper
{
    private const PREFIX = 'v1:';
    private const CIPHER = 'aes-256-gcm';

    /**
     * Encrypts a secret for storage. An empty secret stays empty.
     *
     * @param string $plain Secret
     * @return string Stored value
     * @throws Exception When OpenSSL cannot encrypt
     */
    public static function encrypt(string $plain): string
    {
        if ('' === $plain) {
            return '';
        }

        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, self::CIPHER, self::getKey(), OPENSSL_RAW_DATA, $iv, $tag);

        if (false === $cipher || 16 !== strlen($tag)) {
            throw new Exception('Unable to encrypt the secret');
        }

        return self::PREFIX . base64_encode($iv . $tag . $cipher);
    }

    /**
     * Decrypts a stored secret.
     *
     * @param string $stored Stored value
     * @return string Secret, empty for an empty value or a value that cannot be decrypted (another installation key)
     */
    public static function decrypt(string $stored): string
    {
        if (!str_starts_with($stored, self::PREFIX)) {
            return '';
        }

        $data = base64_decode(substr($stored, strlen(self::PREFIX)), true);

        if (false === $data || strlen($data) < 29) {
            return '';
        }

        $plain = openssl_decrypt(substr($data, 28), self::CIPHER, self::getKey(), OPENSSL_RAW_DATA, substr($data, 0, 12), substr($data, 12, 16));

        return false === $plain ? '' : $plain;
    }

    /**
     * Returns a hint of a secret for the settings screen: its start and its last four characters.
     *
     * @param string $plain  Secret
     * @param int    $prefix Number of leading characters shown
     * @return string For example sk_test_…a1b2, empty for an empty secret
     */
    public static function getHint(string $plain, int $prefix = 8): string
    {
        if ('' === $plain) {
            return '';
        }

        return mb_substr($plain, 0, $prefix) . '…' . mb_substr($plain, -4);
    }

    /**
     * Returns the encryption key derived from the application key.
     *
     * @return string 32 bytes
     */
    private static function getKey(): string
    {
        return hash('sha256', 'Core_Secret_Helper|' . (string)vglobal('application_unique_key'), true);
    }
}
