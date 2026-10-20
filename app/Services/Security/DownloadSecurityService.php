<?php

namespace App\Services\Security;

use App\Exceptions\Douyin\InvalidUrlException;

class DownloadSecurityService
{
    public function assertSafeRemoteUrl(string $url): void
    {
        $parts = parse_url($url);

        if (! is_array($parts) || empty($parts['host'])) {
            throw new InvalidUrlException('media url unparseable');
        }

        $scheme = strtolower($parts['scheme'] ?? '');

        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidUrlException('media url scheme not allowed');
        }

        $host = strtolower($parts['host']);

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if ($this->isPrivateIp($host)) {
                throw new InvalidUrlException('media url targets private ip');
            }
            return;
        }

        if ($host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')
        ) {
            throw new InvalidUrlException('media url targets local hostname');
        }

        $ips = $this->resolveHost($host);

        if (empty($ips)) {
            throw new InvalidUrlException('media url host did not resolve');
        }

        foreach ($ips as $ip) {
            if ($this->isPrivateIp($ip)) {
                throw new InvalidUrlException('media url resolves to private ip');
            }
        }
    }

    public function sanitizeFilename(string $filename, string $fallback = 'douyin-video.mp4'): string
    {
        $filename = basename($filename);
        $filename = preg_replace('#[\x00-\x1F\x7F"\'\\\\/]+#', '', $filename) ?? '';
        $filename = preg_replace('#[^A-Za-z0-9._\- ]+#u', '_', $filename) ?? '';
        $filename = trim($filename, " .\t\n\r\0\x0B");
        $filename = ltrim($filename, '.');

        if (strlen($filename) > 180) {
            $filename = substr($filename, 0, 180);
        }

        if ($filename === '' || $filename === '_' || ! preg_match('#\.[a-z0-9]{2,5}$#i', $filename)) {
            return $fallback;
        }

        return $filename;
    }

    private function resolveHost(string $host): array
    {
        $ips = @gethostbynamel($host);

        if ($ips === false || $ips === []) {
            $records = @dns_get_record($host, DNS_AAAA);
            if (is_array($records)) {
                foreach ($records as $rec) {
                    if (! empty($rec['ipv6'])) {
                        $ips[] = $rec['ipv6'];
                    }
                }
            }
        }

        return is_array($ips) ? $ips : [];
    }

    private function isPrivateIp(string $ip): bool
    {
        return filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        ) === false;
    }
}