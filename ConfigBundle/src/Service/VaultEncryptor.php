<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class VaultEncryptor
{
    private const string MARKER = 'C975L:';

    // GCM authenticates what it decrypts: a wrong key or an altered ciphertext fails on the tag, where CBC had nothing to fail on and handed back whatever the padding let through
    private const string ALGO = 'aes-256-gcm';

    // What every value stored before this was written with. Read here, never written again - c975l:config:encrypt-sensitive rewrites what it finds
    private const string LEGACY_ALGO = 'aes-256-cbc';

    // GCM's own nonce length, and the tag openssl appends. Both are stated because the payload is laid out on them: iv, then tag, then ciphertext
    private const int IV_LENGTH = 12;

    private const int TAG_LENGTH = 16;

    private const int LEGACY_IV_LENGTH = 16;

    public function __construct(
        #[Autowire(env: 'default::C975L_VAULT_KEY')]
        private readonly ?string $vaultKey,
    ) {
    }

    // Encrypts a plain-text value and returns the stored format C975L:<base64(iv+tag+ciphertext)>
    public function encrypt(string $plainValue): string
    {
        if ('' === $plainValue) {
            return '';
        }

        $key = $this->deriveKey();
        $iv = random_bytes(self::IV_LENGTH);
        $tag = '';

        $ciphertext = openssl_encrypt($plainValue, self::ALGO, $key, OPENSSL_RAW_DATA, $iv, $tag, '', self::TAG_LENGTH);
        if (false === $ciphertext) {
            throw new \RuntimeException('Encryption failed.');
        }

        return self::MARKER . base64_encode($iv . $tag . $ciphertext);
    }

    // Decrypts a stored value, whichever of the two formats it was written in
    public function decrypt(string $encryptedValue): string
    {
        if ('' === $encryptedValue) {
            return '';
        }

        if (!$this->isEncrypted($encryptedValue)) {
            // Value not yet encrypted (pre-migration plaintext) — return as-is
            return $encryptedValue;
        }

        $raw = $this->rawPayload($encryptedValue);
        $key = $this->deriveKey();

        // Current format tried first: a legacy payload cannot pass GCM's tag, but a current one read as CBC gives garbage once in 256
        $plain = $this->decryptCurrent($raw, $key);

        if (false === $plain) {
            $plain = $this->decryptLegacy($raw, $key);
        }

        if (false === $plain) {
            // Distinguishes a wrong key (nothing read) from a non-text value rejected by the UTF-8 guard, so logs don't blame the key wrongly
            if (false !== $this->decryptLegacyRaw($raw, $key)) {
                throw new \RuntimeException('Decryption failed: this legacy value did not come back as text. Either the key is wrong, or the value was not text to begin with - re-encrypt it from its source with "c975l:config:encrypt-sensitive".');
            }

            throw new \RuntimeException('Decryption failed. Check your C975L_VAULT_KEY.');
        }

        return $plain;
    }

    // Returns true if the value was produced by this encryptor
    public function isEncrypted(string $value): bool
    {
        return str_starts_with($value, self::MARKER);
    }

    // Whether a stored value still uses the old format, for c975l:config:encrypt-sensitive to convert only once; false if the key cannot read it
    public function isLegacyEncrypted(string $value): bool
    {
        if ('' === $value || !$this->isEncrypted($value) || !$this->isKeyDefined()) {
            return false;
        }

        $raw = $this->rawPayload($value);
        $key = $this->deriveKey();

        return false === $this->decryptCurrent($raw, $key) && false !== $this->decryptLegacy($raw, $key);
    }

    // Returns true if the vault key is defined
    public function isKeyDefined(): bool
    {
        return null !== $this->vaultKey && '' !== $this->vaultKey;
    }

    // The stored value with its marker off and its base64 undone, as the two formats below read it
    private function rawPayload(string $encryptedValue): string
    {
        return (string) base64_decode(substr($encryptedValue, strlen(self::MARKER)), true);
    }

    private function decryptCurrent(string $raw, string $key): string | false
    {
        if (strlen($raw) <= self::IV_LENGTH + self::TAG_LENGTH) {
            return false;
        }

        return openssl_decrypt(
            substr($raw, self::IV_LENGTH + self::TAG_LENGTH),
            self::ALGO,
            $key,
            OPENSSL_RAW_DATA,
            substr($raw, 0, self::IV_LENGTH),
            substr($raw, self::IV_LENGTH, self::TAG_LENGTH)
        );
    }

    // CBC is unauthenticated and a wrong key passes padding once in 256, so non-UTF-8 is rejected, using preg_match as mbstring isn't required
    private function decryptLegacy(string $raw, string $key): string | false
    {
        $plain = $this->decryptLegacyRaw($raw, $key);

        if (false === $plain || 1 !== preg_match('//u', $plain)) {
            return false;
        }

        return $plain;
    }

    // Same read without the text guard, only for decrypt() to tell a wrong key from a non-text value
    private function decryptLegacyRaw(string $raw, string $key): string | false
    {
        if (strlen($raw) <= self::LEGACY_IV_LENGTH) {
            return false;
        }

        return openssl_decrypt(
            substr($raw, self::LEGACY_IV_LENGTH),
            self::LEGACY_ALGO,
            $key,
            OPENSSL_RAW_DATA,
            substr($raw, 0, self::LEGACY_IV_LENGTH)
        );
    }

    private function deriveKey(): string
    {
        if (!$this->isKeyDefined()) {
            throw new \RuntimeException('C975L_VAULT_KEY is not defined. Add it to your .env.local to handle sensitive settings.');
        }

        return hash('sha256', $this->vaultKey, true);
    }
}
