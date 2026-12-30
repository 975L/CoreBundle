<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Service;

use c975L\ConfigBundle\Service\VaultEncryptor;
use PHPUnit\Framework\TestCase;

class VaultEncryptorTest extends TestCase
{
    public function testEncryptThenDecryptRoundTripsToTheOriginalPlainValue(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $encrypted = $encryptor->encrypt('secret-api-key');

        $this->assertNotSame('secret-api-key', $encrypted);
        $this->assertSame('secret-api-key', $encryptor->decrypt($encrypted));
    }

    public function testEncryptPrefixesTheStoredValueWithTheMarker(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $this->assertTrue($encryptor->isEncrypted($encryptor->encrypt('value')));
        $this->assertFalse($encryptor->isEncrypted('plain-value'));
    }

    // Two encryptions of the same value must differ (random IV), yet both decrypt back correctly
    public function testEncryptUsesARandomIvSoTwoEncryptionsOfTheSameValueDiffer(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $first = $encryptor->encrypt('same-value');
        $second = $encryptor->encrypt('same-value');

        $this->assertNotSame($first, $second);
        $this->assertSame('same-value', $encryptor->decrypt($first));
        $this->assertSame('same-value', $encryptor->decrypt($second));
    }

    public function testEncryptAndDecryptReturnEmptyStringForEmptyInput(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $this->assertSame('', $encryptor->encrypt(''));
        $this->assertSame('', $encryptor->decrypt(''));
    }

    // Values stored before the vault key was introduced (plain text) are returned unchanged
    public function testDecryptReturnsUnrecognizedValueAsIsWhenNotMarked(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $this->assertSame('pre-migration-plaintext', $encryptor->decrypt('pre-migration-plaintext'));
    }

    // A fixture encrypted with "another-key", picked so the key under test passes padding and CBC returns garbage
    private const string PAYLOAD_PASSING_THE_PADDING_UNDER_ANOTHER_KEY = 'C975L:Kj3nknnmY7XPzEAnTH+843u/nRSGns9AxYPdINABf/TibAvRqW65YRocirDLhIKH';

    // Two values captured from the old aes-256-cbc, proving existing rows keep opening
    private const string LEGACY_PAYLOAD = 'C975L:2w9FrnRq99FtTi9eKuCCLOZ6aWWRiCK0FVqd2zyk9WYR9o7sgHCO8yp+tFVZ1YNv';

    private const string LEGACY_PAYLOAD_PLAIN = 'sk_live_secret_value';

    private const string LEGACY_PAYLOAD_OUTSIDE_ASCII = 'C975L:deSOb9EJhJ0IscH/WlDc+3r5uJHXjGWsn+GNQBbZ3Q/Yv6yFgGI28BupeUqePXQw';

    private const string LEGACY_PAYLOAD_OUTSIDE_ASCII_PLAIN = "Clé d'API avec accents €";

    // A wrong CBC key passes padding once in 256, so non-text results are rejected before overwriting and losing a secret
    public function testDecryptWithAWrongKeyThrowsEvenWhenThePaddingHappensToPass(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Decryption failed');

        $encryptor->decrypt(self::PAYLOAD_PASSING_THE_PADDING_UNDER_ANOTHER_KEY);
    }

    // A legacy non-text value is refused under its own key, and told apart so the owner doesn't rotate a good key
    public function testDecryptTellsALegacyValueThatIsNotTextApartFromAWrongKey(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');
        $iv = random_bytes(16);
        $ciphertext = openssl_encrypt("\xff\xfe\x00binary", 'aes-256-cbc', hash('sha256', 'a-test-vault-key', true), \OPENSSL_RAW_DATA, $iv);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('did not come back as text');

        $encryptor->decrypt('C975L:' . base64_encode($iv . $ciphertext));
    }

    // The check above reads the plain text, so it has to let through everything a setting legitimately holds - an accented label, a currency sign, an emoji - and not just ascii
    public function testDecryptRoundTripsAValueOutsideAscii(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        foreach (['Clé d\'API', 'Prix : 12 €', 'Signé 🔐', "Deux\nlignes"] as $value) {
            $this->assertSame($value, $encryptor->decrypt($encryptor->encrypt($value)));
        }
    }

    // The rows every site already holds: they open under the same key, and nothing had to be done to them first
    public function testDecryptStillReadsAValueWrittenInTheLegacyFormat(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $this->assertSame(self::LEGACY_PAYLOAD_PLAIN, $encryptor->decrypt(self::LEGACY_PAYLOAD));
        $this->assertSame(self::LEGACY_PAYLOAD_OUTSIDE_ASCII_PLAIN, $encryptor->decrypt(self::LEGACY_PAYLOAD_OUTSIDE_ASCII));
    }

    // Both formats share one marker, told apart by reading, which keeps conversion from rewriting rows each deployment
    public function testIsLegacyEncryptedTellsTheTwoFormatsApart(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $this->assertTrue($encryptor->isLegacyEncrypted(self::LEGACY_PAYLOAD));
        $this->assertFalse($encryptor->isLegacyEncrypted($encryptor->encrypt(self::LEGACY_PAYLOAD_PLAIN)));
    }

    // A converted value is the same secret in the current format, not a re-keyed one: the key never moves, only the algorithm holding it does
    public function testConvertingALegacyValueKeepsTheSecretAndLeavesTheLegacyFormat(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');

        $converted = $encryptor->encrypt($encryptor->decrypt(self::LEGACY_PAYLOAD));

        $this->assertStringStartsWith('C975L:', $converted);
        $this->assertSame(self::LEGACY_PAYLOAD_PLAIN, $encryptor->decrypt($converted));
        $this->assertFalse($encryptor->isLegacyEncrypted($converted));
    }

    // What the legacy format could not do at all: a ciphertext altered in the database is caught by the tag, where CBC would have handed back whatever those bytes decrypted to
    public function testDecryptRejectsAnAlteredCiphertext(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');
        $raw = base64_decode(substr($encryptor->encrypt('sk_live_secret_value'), 6), true);
        $raw[30] = "\0" === $raw[30] ? "\1" : "\0";

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Decryption failed');

        $encryptor->decrypt('C975L:' . base64_encode($raw));
    }

    // A malformed payload fails openssl_decrypt() deterministically without warning, unlike the wrong-key case
    public function testDecryptWithMalformedPayloadThrowsRuntimeException(): void
    {
        $encryptor = new VaultEncryptor('a-test-vault-key');
        $malformed = 'C975L:' . base64_encode(str_repeat("\0", 16) . 'short');

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('Decryption failed');

        $encryptor->decrypt($malformed);
    }

    public function testEncryptWithoutVaultKeyThrowsRuntimeException(): void
    {
        $encryptor = new VaultEncryptor(null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessageIsOrContains('C975L_VAULT_KEY is not defined');

        $encryptor->encrypt('value');
    }

    public function testIsKeyDefinedReflectsWhetherAVaultKeyWasProvided(): void
    {
        $this->assertTrue(new VaultEncryptor('a-key')->isKeyDefined());
        $this->assertFalse(new VaultEncryptor(null)->isKeyDefined());
        $this->assertFalse(new VaultEncryptor('')->isKeyDefined());
    }
}
