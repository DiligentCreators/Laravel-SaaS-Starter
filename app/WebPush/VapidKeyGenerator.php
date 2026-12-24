<?php

namespace App\WebPush;

use OpenSSLAsymmetricKey;
use RuntimeException;

class VapidKeyGenerator
{
    private const COORDINATE_LENGTH = 32;

    /**
     * Generate a VAPID key pair.
     *
     * @return array{publicKey: string, privateKey: string}
     */
    public function generate(): array
    {
        $key = openssl_pkey_new($this->keyOptions());

        if (! $key instanceof OpenSSLAsymmetricKey) {
            throw new RuntimeException('Unable to generate VAPID keys.');
        }

        $details = openssl_pkey_get_details($key);

        if (! is_array($details)
            || ! isset($details['ec']['x'], $details['ec']['y'], $details['ec']['d'])
            || ! is_string($details['ec']['x'])
            || ! is_string($details['ec']['y'])
            || ! is_string($details['ec']['d'])) {
            throw new RuntimeException('Unable to generate valid VAPID keys.');
        }

        $publicKey = "\x04".$this->padCoordinate($details['ec']['x']).$this->padCoordinate($details['ec']['y']);
        $privateKey = $this->padCoordinate($details['ec']['d']);

        return [
            'publicKey' => $this->base64UrlEncode($publicKey),
            'privateKey' => $this->base64UrlEncode($privateKey),
        ];
    }

    /**
     * OpenSSL options for a P-256 key, including a config file when needed.
     *
     * Windows PHP web processes often have no OPENSSL_CONF and fail EC key
     * generation unless the config path is passed explicitly.
     *
     * @return array{private_key_type: int, curve_name: string, config?: string}
     */
    private function keyOptions(): array
    {
        $options = [
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => 'prime256v1',
        ];

        $config = $this->opensslConfigPath();

        if ($config !== null) {
            $options['config'] = $config;
        }

        return $options;
    }

    /**
     * Find an OpenSSL config file for this PHP process.
     */
    private function opensslConfigPath(): ?string
    {
        $configured = getenv('OPENSSL_CONF');

        $candidates = [
            is_string($configured) ? $configured : null,
            dirname(PHP_BINARY).DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
            PHP_BINDIR.DIRECTORY_SEPARATOR.'extras'.DIRECTORY_SEPARATOR.'ssl'.DIRECTORY_SEPARATOR.'openssl.cnf',
        ];

        foreach ($candidates as $path) {
            if (is_string($path) && $path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    /**
     * Left-pad an EC coordinate to 32 bytes.
     */
    private function padCoordinate(string $coordinate): string
    {
        return str_pad($coordinate, self::COORDINATE_LENGTH, "\0", STR_PAD_LEFT);
    }

    /**
     * Encode bytes as unpadded base64url.
     */
    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
