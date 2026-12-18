<?php

/*
 * (c) 2026: 975L <contact@975l.com>
 * (c) 2026: Laurent Marquet <laurent.marquet@laposte.net>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace c975L\ConfigBundle\Tests\Fixtures;

// A device in PHP: one EC key, answering a site's options as a browser does, so a ceremony is checked by the real library against a real signature
class SoftAuthenticator
{
    private readonly \OpenSSLAsymmetricKey $key;

    public string $id;

    public function __construct(private readonly string $origin, private readonly string $domain)
    {
        $this->key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => \OPENSSL_KEYTYPE_EC]) ?: throw new \RuntimeException('No EC key.');
        $this->id = random_bytes(32);
    }

    // The answer to navigator.credentials.create(), "none" attestation
    /** @param array<string, mixed> $options */
    public function create(array $options, int $flags = 0x45): string
    {
        $point = openssl_pkey_get_details($this->key)['ec'];
        $cose = "\xA5\x01\x02\x03\x26\x20\x01\x21\x58\x20" . str_pad($point['x'], 32, "\0", \STR_PAD_LEFT) . "\x22\x58\x20" . str_pad($point['y'], 32, "\0", \STR_PAD_LEFT);
        $data = $this->authenticatorData($flags, 0) . str_repeat("\0", 16) . pack('n', 32) . $this->id . $cose;

        return $this->answer([
            'clientDataJSON' => self::encode($this->clientData('webauthn.create', $options['challenge'])),
            'attestationObject' => self::encode("\xA3\x63fmt\x64none\x67attStmt\xA0\x68authData\x58" . \chr(\strlen($data)) . $data),
        ]);
    }

    // The answer to navigator.credentials.get()
    /** @param array<string, mixed> $options */
    public function sign(array $options, string $userHandle, int $counter = 1, int $flags = 0x05): string
    {
        $client = $this->clientData('webauthn.get', $options['challenge']);
        $data = $this->authenticatorData($flags, $counter);
        openssl_sign($data . hash('sha256', $client, true), $signature, $this->key, \OPENSSL_ALGO_SHA256);

        return $this->answer([
            'clientDataJSON' => self::encode($client),
            'authenticatorData' => self::encode($data),
            'signature' => self::encode($signature),
            'userHandle' => $userHandle,
        ]);
    }

    private function authenticatorData(int $flags, int $counter): string
    {
        return hash('sha256', $this->domain, true) . \chr($flags) . pack('N', $counter);
    }

    private function clientData(string $type, string $challenge): string
    {
        return json_encode(['type' => $type, 'challenge' => $challenge, 'origin' => $this->origin, 'crossOrigin' => false], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_SLASHES);
    }

    /** @param array<string, string> $response */
    private function answer(array $response): string
    {
        return json_encode(['id' => self::encode($this->id), 'rawId' => self::encode($this->id), 'type' => 'public-key', 'response' => $response], \JSON_THROW_ON_ERROR);
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
