<?php

namespace App\Services\Security;

class DownloadTokenService
{
    private const DEFAULT_TTL = 600;

    public function issue(string $cacheKey, int $index, int $ttl = self::DEFAULT_TTL): string
    {
        $payload = [
            'k' => $cacheKey,
            'i' => $index,
            'e' => time() + $ttl,
        ];

        $json    = json_encode($payload);
        $encoded = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');
        $sig     = substr(hash_hmac('sha256', $encoded, $this->secret()), 0, 32);

        return $encoded . '.' . $sig;
    }

    public function verify(string $token): ?array
    {
        if (! preg_match('#^([A-Za-z0-9_\-]+)\.([a-f0-9]{32})$#', $token, $m)) {
            return null;
        }

        $encoded = $m[1];
        $sig     = $m[2];

        $expected = substr(hash_hmac('sha256', $encoded, $this->secret()), 0, 32);

        if (! hash_equals($expected, $sig)) {
            return null;
        }

        $json = base64_decode(strtr($encoded, '-_', '+/'), true);

        if ($json === false) {
            return null;
        }

        $payload = json_decode($json, true);

        if (! is_array($payload)
            || ! isset($payload['k'], $payload['i'], $payload['e'])
            || ! is_string($payload['k'])
            || ! is_int($payload['i'])
            || ! is_int($payload['e'])
        ) {
            return null;
        }

        if ($payload['e'] < time()) {
            return null;
        }

        return [
            'cache_key' => $payload['k'],
            'index'     => $payload['i'],
        ];
    }

    private function secret(): string
    {
        return (string) config('app.key');
    }
}