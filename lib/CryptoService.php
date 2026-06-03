<?php

class CryptoService
{
    private const CIPHER = 'aes-256-gcm';
    private const DEFAULT_KEY_VERSION = 'v1';

    private static function getKeyVersion(): string
    {
        $version = getenv('NEXUS_MSG_DEFAULT_KEY_VERSION');
        if (!$version) {
            return self::DEFAULT_KEY_VERSION;
        }
        return trim((string) $version);
    }

    private static function getKeyMaterial(string $version): string
    {
        $envName = 'NEXUS_MSG_KEY_' . strtoupper($version);
        $key = getenv($envName);

        if (!$key) {
            // Dev fallback to keep local environment functional.
            $key = 'dev-only-nexus-message-key-' . $version;
        }

        return hash('sha256', (string) $key, true);
    }

    public static function encrypt(?string $plaintext, array $aadContext = []): array
    {
        $plain = (string) ($plaintext ?? '');
        $nonce = random_bytes(12);
        $tag = '';
        $version = self::getKeyVersion();
        $key = self::getKeyMaterial($version);
        $aad = json_encode($aadContext, JSON_UNESCAPED_UNICODE);
        if ($aad === false) {
            $aad = '';
        }

        $ciphertext = openssl_encrypt(
            $plain,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $aad
        );

        if ($ciphertext === false) {
            throw new RuntimeException('Failed to encrypt message');
        }

        return [
            'ciphertext' => base64_encode($ciphertext),
            'nonce' => base64_encode($nonce),
            'tag' => base64_encode($tag),
            'key_version' => $version,
        ];
    }

    public static function decrypt(?string $ciphertextB64, ?string $nonceB64, ?string $tagB64, ?string $keyVersion, array $aadContext = []): string
    {
        if (!$ciphertextB64 || !$nonceB64 || !$tagB64 || !$keyVersion) {
            return '';
        }

        $ciphertext = base64_decode($ciphertextB64, true);
        $nonce = base64_decode($nonceB64, true);
        $tag = base64_decode($tagB64, true);
        if ($ciphertext === false || $nonce === false || $tag === false) {
            return '';
        }

        $aad = json_encode($aadContext, JSON_UNESCAPED_UNICODE);
        if ($aad === false) {
            $aad = '';
        }

        $plain = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            self::getKeyMaterial((string) $keyVersion),
            OPENSSL_RAW_DATA,
            $nonce,
            $tag,
            $aad
        );

        if ($plain === false) {
            return '';
        }

        return (string) $plain;
    }
}
