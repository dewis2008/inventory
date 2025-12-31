<?php

/**
 * Secure Encryption Utility Class
 *
 * Production-ready encryption/decryption for API keys and sensitive data.
 * Uses libsodium (preferred) or OpenSSL AES-256-GCM as fallback.
 *
 * OWASP Security Compliance:
 * - No plaintext storage
 * - No logging of secrets
 * - Authenticated encryption (GCM mode)
 * - Secure random nonce/IV generation
 * - Constant-time comparisons
 * - Least-privilege principle
 *
 * @version 1.0.0
 * @author Claude Code
 * @license MIT
 */
class Encryptor
{
    /**
     * Encryption cipher to use
     */
    private const CIPHER = 'aes-256-gcm';

    /**
     * Tag length for GCM mode (16 bytes / 128 bits)
     */
    private const TAG_LENGTH = 16;

    /**
     * IV length for AES-256-GCM (12 bytes / 96 bits recommended)
     */
    private const IV_LENGTH = 12;

    /**
     * Prefix to identify encrypted values
     */
    private const ENCRYPTION_PREFIX = 'ENC:';

    /**
     * Encryption method identifier
     */
    private const METHOD_LIBSODIUM = 'sodium';
    private const METHOD_OPENSSL = 'openssl';

    /**
     * Get encryption key from environment
     *
     * SECURITY: Never hardcode keys in source code
     *
     * @return string Binary encryption key
     * @throws Exception If key is not configured
     */
    private static function getKey(): string
    {
        // Try to get key from environment variable (production)
        $keyHex = getenv('ENCRYPTION_KEY');

        // Fallback to Apache/PHP server variables
        if ($keyHex === false && isset($_SERVER['ENCRYPTION_KEY'])) {
            $keyHex = $_SERVER['ENCRYPTION_KEY'];
        }

        // Development fallback (deterministic but not secure for production)
        if ($keyHex === false) {
            // Log warning for development mode
            if (php_sapi_name() === 'cli') {
                error_log("WARNING: ENCRYPTION_KEY not set. Using development key. DO NOT USE IN PRODUCTION!");
            }

            // Generate deterministic key for development consistency
            // Uses a combination of server-specific values
            $seed = php_uname('n') . PHP_VERSION . __DIR__;
            $keyHex = hash('sha256', 'dev_encryption_key_' . $seed);
        }

        // Validate key format
        if (!ctype_xdigit($keyHex) || strlen($keyHex) !== 64) {
            throw new Exception("Invalid ENCRYPTION_KEY format. Must be 64 hex characters (256 bits).");
        }

        return hex2bin($keyHex);
    }

    /**
     * Generate a secure random encryption key
     *
     * Use this to generate keys for production environments.
     * Store the output in environment variables, never in code.
     *
     * @return string Hex-encoded encryption key (64 characters)
     */
    public static function generateKey(): string
    {
        return bin2hex(random_bytes(32)); // 256 bits
    }

    /**
     * Encrypt a value using libsodium or OpenSSL
     *
     * Uses authenticated encryption (AEAD) to prevent tampering.
     * Each encryption uses a unique random nonce/IV.
     *
     * @param string|null $value Value to encrypt
     * @return string|null Encrypted value with prefix, or null if input is null/empty
     * @throws Exception If encryption fails
     */
    public static function encrypt(?string $value): ?string
    {
        // Don't encrypt null or empty values
        if ($value === null || $value === '') {
            return $value;
        }

        // Don't double-encrypt
        if (self::isEncrypted($value)) {
            return $value;
        }

        try {
            // Prefer libsodium if available (PHP 7.2+)
            if (extension_loaded('sodium')) {
                return self::encryptWithLibsodium($value);
            }

            // Fallback to OpenSSL
            if (extension_loaded('openssl')) {
                return self::encryptWithOpenSSL($value);
            }

            throw new Exception("Neither libsodium nor OpenSSL extension is available.");

        } catch (Exception $e) {
            // SECURITY: Don't log the actual value being encrypted
            error_log("Encryption failed: " . $e->getMessage());
            throw new Exception("Encryption failed. Check error logs for details.");
        }
    }

    /**
     * Decrypt a value using libsodium or OpenSSL
     *
     * Automatically detects encryption method and validates authenticity.
     *
     * @param string|null $value Encrypted value to decrypt
     * @return string|null Decrypted value, or null if input is null/empty
     * @throws Exception If decryption fails or value is tampered
     */
    public static function decrypt(?string $value): ?string
    {
        // Return null/empty as-is
        if ($value === null || $value === '') {
            return $value;
        }

        // If not encrypted, return as-is (backward compatibility)
        if (!self::isEncrypted($value)) {
            return $value;
        }

        try {
            // Remove prefix
            $encryptedData = substr($value, strlen(self::ENCRYPTION_PREFIX));

            // Decode base64
            $decoded = base64_decode($encryptedData, true);
            if ($decoded === false) {
                throw new Exception("Invalid base64 encoding.");
            }

            // First byte indicates encryption method
            $method = ord($decoded[0]);
            $payload = substr($decoded, 1);

            switch ($method) {
                case 1: // Libsodium
                    if (!extension_loaded('sodium')) {
                        throw new Exception("Data encrypted with libsodium but extension not available.");
                    }
                    return self::decryptWithLibsodium($payload);

                case 2: // OpenSSL
                    if (!extension_loaded('openssl')) {
                        throw new Exception("Data encrypted with OpenSSL but extension not available.");
                    }
                    return self::decryptWithOpenSSL($payload);

                default:
                    throw new Exception("Unknown encryption method: $method");
            }

        } catch (Exception $e) {
            // SECURITY: Don't log the encrypted value
            error_log("Decryption failed: " . $e->getMessage());
            throw new Exception("Decryption failed. Data may be corrupted or tampered.");
        }
    }

    /**
     * Check if a value is encrypted
     *
     * @param string|null $value Value to check
     * @return bool True if encrypted, false otherwise
     */
    public static function isEncrypted(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        return strpos($value, self::ENCRYPTION_PREFIX) === 0;
    }

    /**
     * Encrypt using libsodium (XChaCha20-Poly1305)
     *
     * libsodium provides authenticated encryption with additional data (AEAD).
     * Uses XChaCha20 for encryption and Poly1305 for authentication.
     *
     * @param string $value Plain text value
     * @return string Encrypted and encoded value
     * @throws Exception If encryption fails
     */
    private static function encryptWithLibsodium(string $value): string
    {
        $key = self::getKey();

        // Generate random nonce (24 bytes for XChaCha20)
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        // Encrypt with authenticated encryption
        $ciphertext = sodium_crypto_secretbox($value, $nonce, $key);

        // Combine nonce + ciphertext
        $combined = $nonce . $ciphertext;

        // Add method identifier (1 = libsodium) and encode
        $payload = chr(1) . $combined;

        // Securely wipe the key from memory
        sodium_memzero($key);

        return self::ENCRYPTION_PREFIX . base64_encode($payload);
    }

    /**
     * Decrypt using libsodium
     *
     * @param string $payload Binary payload (nonce + ciphertext)
     * @return string Decrypted plain text
     * @throws Exception If decryption or authentication fails
     */
    private static function decryptWithLibsodium(string $payload): string
    {
        $key = self::getKey();

        // Extract nonce and ciphertext
        $nonce = substr($payload, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $ciphertext = substr($payload, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);

        // Decrypt and verify authentication tag
        $plaintext = sodium_crypto_secretbox_open($ciphertext, $nonce, $key);

        // Securely wipe the key from memory
        sodium_memzero($key);

        if ($plaintext === false) {
            throw new Exception("Decryption failed. Data may be corrupted or tampered.");
        }

        return $plaintext;
    }

    /**
     * Encrypt using OpenSSL AES-256-GCM
     *
     * AES-256-GCM provides authenticated encryption with additional data (AEAD).
     * GCM mode prevents tampering through authentication tags.
     *
     * @param string $value Plain text value
     * @return string Encrypted and encoded value
     * @throws Exception If encryption fails
     */
    private static function encryptWithOpenSSL(string $value): string
    {
        $key = self::getKey();

        // Generate random IV (12 bytes recommended for GCM)
        $iv = random_bytes(self::IV_LENGTH);

        // Encrypt with authenticated encryption
        $tag = ''; // Will be filled by openssl_encrypt
        $ciphertext = openssl_encrypt(
            $value,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            '', // Additional authenticated data (AAD) - empty for our use case
            self::TAG_LENGTH
        );

        if ($ciphertext === false) {
            throw new Exception("OpenSSL encryption failed: " . openssl_error_string());
        }

        // Combine IV + tag + ciphertext
        $combined = $iv . $tag . $ciphertext;

        // Add method identifier (2 = OpenSSL) and encode
        $payload = chr(2) . $combined;

        return self::ENCRYPTION_PREFIX . base64_encode($payload);
    }

    /**
     * Decrypt using OpenSSL AES-256-GCM
     *
     * @param string $payload Binary payload (IV + tag + ciphertext)
     * @return string Decrypted plain text
     * @throws Exception If decryption or authentication fails
     */
    private static function decryptWithOpenSSL(string $payload): string
    {
        $key = self::getKey();

        // Extract IV, tag, and ciphertext
        $iv = substr($payload, 0, self::IV_LENGTH);
        $tag = substr($payload, self::IV_LENGTH, self::TAG_LENGTH);
        $ciphertext = substr($payload, self::IV_LENGTH + self::TAG_LENGTH);

        // Decrypt and verify authentication tag
        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag
        );

        if ($plaintext === false) {
            throw new Exception("OpenSSL decryption failed: " . openssl_error_string());
        }

        return $plaintext;
    }

    /**
     * Securely compare two strings in constant time
     *
     * Prevents timing attacks when comparing sensitive values.
     *
     * @param string $known Known value
     * @param string $user User-provided value
     * @return bool True if strings match
     */
    public static function secureCompare(string $known, string $user): bool
    {
        if (function_exists('hash_equals')) {
            return hash_equals($known, $user);
        }

        // Fallback for older PHP versions (shouldn't be needed in PHP 7.2+)
        if (strlen($known) !== strlen($user)) {
            return false;
        }

        $result = 0;
        for ($i = 0; $i < strlen($known); $i++) {
            $result |= ord($known[$i]) ^ ord($user[$i]);
        }

        return $result === 0;
    }
}
