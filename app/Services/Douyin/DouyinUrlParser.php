<?php

namespace App\Services\Douyin;

use App\Exceptions\Douyin\InvalidUrlException;
use App\Exceptions\Douyin\UnsupportedUrlException;

class DouyinUrlParser
{
    /**
     * Regex to find a URL inside a blob of text (Douyin share messages).
     * Stops at whitespace, quotes, angle brackets, and CJK punctuation so we
     * don't grab trailing Chinese full-stops / commas from share text.
     */
    private const URL_IN_TEXT = '#https?://[^\s"\'<>\x{3000}-\x{303F}\x{4E00}-\x{9FFF}\x{FF00}-\x{FFEF}]+#u';

    /**
     * Schemeless fallback: matches a bare "www.douyin.com/..." or "v.douyin.com/..."
     * anywhere in text. Anchored on an allow-listed host so we never match
     * arbitrary words like "not a url".
     */
    private const SCHEMELESS_IN_TEXT = '#(?:^|[\s（【\[\(])((?:www\.)?(?:douyin|iesdouyin)\.com/[^\s"\'<>\x{3000}-\x{303F}\x{4E00}-\x{9FFF}\x{FF00}-\x{FFEF}]+)#u';

    /**
     * Canonical video page path: /video/{numeric_id}
     */
    private const VIDEO_PATH = '#^/video/(\d{10,25})/?$#';

    /**
     * Share-page path used on iesdouyin.com redirects: /share/video/{id}
     */
    private const SHARE_VIDEO_PATH = '#^/share/video/(\d{10,25})/?$#';

    /**
     * Short link code path on v.douyin.com: /{alphanumeric 4..20}
     */
    private const SHORT_CODE_PATH = '#^/([A-Za-z0-9_\-]{4,30})/?$#';

    /**
     * Extract the first Douyin URL found in the input and normalize it.
     *
     * @throws InvalidUrlException
     * @throws UnsupportedUrlException
     */
    public function extract(string $rawInput): string
    {
        $rawInput = trim($rawInput);

        if ($rawInput === '') {
            throw new InvalidUrlException('empty input');
        }

        // 1st pass: explicit http(s) URL in the text.
        if (preg_match(self::URL_IN_TEXT, $rawInput, $m) === 1) {
            $candidate = rtrim($m[0], '.,;:!?)\]}>\'"');
            return $this->normalize($candidate);
        }

        // 2nd pass: schemeless URL like "www.douyin.com/video/123" or
        // "v.douyin.com/iRabc123/". The host must be allow-listed, so this
        // cannot match arbitrary text like "not a url at all".
        if (preg_match(self::SCHEMELESS_IN_TEXT, $rawInput, $m) === 1) {
            $candidate = rtrim($m[1], '.,;:!?)\]}>\'"');
            return $this->normalize($candidate);
        }

        throw new InvalidUrlException('no url found in input');
    }

    /**
     * Normalize any supported input into a canonical https:// URL.
     *
     * @throws InvalidUrlException
     * @throws UnsupportedUrlException
     */
    public function normalize(string $url): string
    {
        $url = trim($url);

        // If there is no scheme at all, assume https.
        if (! preg_match('#^[a-z][a-z0-9+.\-]*:#i', $url)) {
            $url = 'https://' . $url;
        }

        // Explicitly reject non-http schemes before parse_url.
        if (! preg_match('#^https?://#i', $url)) {
            throw new InvalidUrlException('scheme not allowed');
        }

        // Upgrade http:// to https://
        $url = preg_replace('#^http://#i', 'https://', $url);

        $parts = parse_url($url);

        if ($parts === false || empty($parts['host'])) {
            throw new InvalidUrlException('unparseable url');
        }

        $host = rtrim(strtolower($parts['host']), '.');

        // Reject raw IPs (public or private) — Douyin never serves pages from IPs.
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            throw new InvalidUrlException('ip literal not allowed');
        }

        $this->assertNotPrivateHost($host);

        if (! $this->isAllowedHost($host)) {
            throw new UnsupportedUrlException("host not supported: {$host}");
        }

        $path = $parts['path'] ?? '/';

        // Canonicalize /video/{id}
        if (preg_match(self::VIDEO_PATH, $path, $m) === 1) {
            return "https://{$host}/video/{$m[1]}";
        }

        // Canonicalize /share/video/{id} (iesdouyin share pages)
        if (preg_match(self::SHARE_VIDEO_PATH, $path, $m) === 1) {
            return "https://{$host}/share/video/{$m[1]}";
        }

        // Short links on v.douyin.com
        if ($host === 'v.douyin.com' && preg_match(self::SHORT_CODE_PATH, $path, $m) === 1) {
            return "https://v.douyin.com/{$m[1]}/";
        }

        throw new UnsupportedUrlException('unrecognized douyin url shape');
    }

    /**
     * Strict host allow-list. Only the domains defined in config/douyin.php
     * are accepted.
     */
    public function isAllowedHost(string $host): bool
    {
        $host = rtrim(strtolower($host), '.');

        $allowed = (array) config('douyin.allowed_hosts', []);

        return in_array($host, $allowed, true);
    }

    /**
     * Classify a normalized URL.
     *
     * @return 'video'|'short'|'unknown'
     */
    public function classify(string $normalizedUrl): string
    {
        $host = strtolower(parse_url($normalizedUrl, PHP_URL_HOST) ?: '');
        $path = parse_url($normalizedUrl, PHP_URL_PATH) ?: '/';

        if ($host === 'v.douyin.com' && preg_match(self::SHORT_CODE_PATH, $path)) {
            return 'short';
        }

        if (preg_match(self::VIDEO_PATH, $path)) {
            return 'video';
        }

        if (preg_match(self::SHARE_VIDEO_PATH, $path)) {
            return 'video';
        }

        return 'unknown';
    }

    /**
     * Extract the numeric video id from:
     *   - /video/{id}
     *   - /share/video/{id}
     * Returns null for short links (the resolver must follow the redirect first).
     */
    public function extractVideoId(string $normalizedUrl): ?string
    {
        $path = parse_url($normalizedUrl, PHP_URL_PATH) ?: '/';

        if (preg_match(self::VIDEO_PATH, $path, $m) === 1) {
            return $m[1];
        }

        if (preg_match(self::SHARE_VIDEO_PATH, $path, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    /**
     * SSRF guard: refuse localhost, private ranges, link-local, etc.
     * Called after IP literal rejection — belt and braces.
     */
    private function assertNotPrivateHost(string $host): void
    {
        if (in_array($host, ['localhost', 'ip6-localhost', 'ip6-loopback'], true)) {
            throw new InvalidUrlException('localhost not allowed');
        }

        if (str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            throw new InvalidUrlException('local hostname not allowed');
        }

        if (preg_match('#^(\d{1,3})\.(\d{1,3})\.(\d{1,3})\.(\d{1,3})$#', $host, $m) === 1) {
            $a = (int) $m[1];
            $b = (int) $m[2];

            $private = $a === 0
                || $a === 10
                || $a === 127
                || ($a === 169 && $b === 254)
                || ($a === 172 && $b >= 16 && $b <= 31)
                || ($a === 192 && $b === 168)
                || $a >= 224;

            if ($private) {
                throw new InvalidUrlException('private/loopback ip not allowed');
            }
        }
    }
}