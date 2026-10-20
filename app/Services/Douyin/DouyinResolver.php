<?php

namespace App\Services\Douyin;

use App\DTOs\MediaSource;
use App\DTOs\ResolvedMedia;
use App\Enums\ErrorCode;
use App\Enums\MediaQuality;
use App\Enums\MediaType;
use App\Exceptions\Douyin\DouyinException;
use App\Exceptions\Douyin\ResolverException;
use App\Exceptions\Douyin\UnsupportedUrlException;
use App\Exceptions\Douyin\VideoNotFoundException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Psr\Log\LoggerInterface;

class DouyinResolver
{
    private const MAX_REDIRECT_HOPS = 5;

    public function __construct(
        private readonly DouyinUrlParser $parser,
    ) {}

    /**
     * Dedicated logger for all Douyin resolver activity.
     * Writes structured JSON to storage/logs/douyin-YYYY-MM-DD.log.
     */
    private function log(): LoggerInterface
    {
        return Log::channel('douyin');
    }

    public function resolve(string $normalizedUrl): ResolvedMedia
    {
        $started = microtime(true);

        if (! config('douyin.enabled', true)) {
            throw new DouyinException(ErrorCode::RESOLVER_DISABLED);
        }

        $this->log()->info('resolve.start', [
            'url'     => $this->redactUrl($normalizedUrl),
            'mock'    => (bool) config('douyin.use_mock', false),
        ]);

        // -------- Demo Mode ---------
        if (config('douyin.use_mock', false)) {
            $resolved = app(MockDouyinResolver::class)->resolve($normalizedUrl);

            $this->log()->info('resolve.success', [
                'mode'       => 'mock',
                'video_id'   => $resolved->videoId,
                'sources'    => count($resolved->sources),
                'duration_ms'=> (int) round((microtime(true) - $started) * 1000),
            ]);

            return $resolved;
        }

        // -------- Real Mode ---------
        $classify = $this->parser->classify($normalizedUrl);

        $canonical = $classify === 'short'
            ? $this->resolveShortLink($normalizedUrl)
            : $normalizedUrl;

        $videoId = $this->parser->extractVideoId($canonical);

        if ($videoId === null) {
            $this->log()->warning('resolve.no_video_id', [
                'canonical' => $this->redactUrl($canonical),
            ]);
            throw new UnsupportedUrlException('could not determine video id after resolution');
        }

        $item = null;

        // Strategy A: parse embedded JSON from the HTML page
        try {
            $html = $this->fetchVideoPage($canonical, $videoId);
            $payload = $this->parseEmbeddedJson($html);
            if ($payload !== null) {
                $item = $this->findItemStruct($payload);
            }
        } catch (DouyinException $e) {
            $this->log()->info('resolve.html_strategy_failed', [
                'video_id' => $videoId,
                'code'     => $e->errorCode->value,
            ]);
        }

        // Strategy B: legacy iesdouyin JSON API
        if ($item === null) {
            $item = $this->fetchViaIesdouyinApi($videoId);
            if ($item !== null) {
                $this->log()->info('resolve.iesdouyin_success', ['video_id' => $videoId]);
            }
        }

        if ($item === null) {
            $this->log()->warning('resolve.all_strategies_failed', [
                'video_id'  => $videoId,
                'canonical' => $this->redactUrl($canonical),
                'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            ]);
            throw ResolverException::sourceNotFound();
        }

        $resolved = $this->buildResolvedMedia($videoId, $canonical, $item);

        $this->log()->info('resolve.success', [
            'mode'        => 'real',
            'video_id'    => $videoId,
            'sources'     => count($resolved->sources),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
        ]);

        return $resolved;
    }

    // -----------------------------------------------------------------
    // Short link resolution
    // -----------------------------------------------------------------

    private function resolveShortLink(string $shortUrl): string
    {
        $current = $shortUrl;

        for ($hop = 0; $hop < self::MAX_REDIRECT_HOPS; $hop++) {
            try {
                $response = Http::connectTimeout((int) config('douyin.connect_timeout', 5))
                    ->timeout((int) config('douyin.timeout', 10))
                    ->withHeaders($this->browserHeaders())
                    ->withOptions(['allow_redirects' => false])
                    ->get($current);
            } catch (ConnectionException $e) {
                $this->log()->warning('shortlink.timeout', [
                    'hop'    => $hop,
                    'target' => $this->redactUrl($current),
                ]);
                throw ResolverException::timeout();
            }

            $status = $response->status();

            if ($status >= 200 && $status < 300) {
                return $current;
            }

            if ($status >= 300 && $status < 400) {
                $location = $response->header('Location');
                if ($location === '') {
                    throw ResolverException::remoteError($status);
                }

                $next = $this->resolveRelativeRedirect($current, $location);
                $host = strtolower((string) parse_url($next, PHP_URL_HOST));

                if (! $this->parser->isAllowedHost($host)) {
                    $this->log()->warning('shortlink.redirect_rejected', [
                        'from_host' => parse_url($current, PHP_URL_HOST),
                        'to_host'   => $host,
                    ]);
                    throw new UnsupportedUrlException('redirect to non-douyin host');
                }

                $current = $next;
                continue;
            }

            throw ResolverException::remoteError($status);
        }

        $this->log()->warning('shortlink.too_many_hops', ['url' => $this->redactUrl($shortUrl)]);
        throw new DouyinException(ErrorCode::TEMPORARY_FAILURE, ['reason' => 'too many redirect hops']);
    }

    private function resolveRelativeRedirect(string $base, string $location): string
    {
        if (preg_match('#^https?://#i', $location)) {
            return $location;
        }

        $parts = parse_url($base);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';

        if (str_starts_with($location, '//')) {
            return "{$scheme}:{$location}";
        }

        if (str_starts_with($location, '/')) {
            return "{$scheme}://{$host}{$location}";
        }

        $path = $parts['path'] ?? '/';
        $dir = rtrim(dirname($path), '/');
        return "{$scheme}://{$host}{$dir}/{$location}";
    }

    // -----------------------------------------------------------------
    // Page fetch
    // -----------------------------------------------------------------

    private function fetchVideoPage(string $canonicalUrl, string $videoId): string
    {
        try {
            $response = Http::connectTimeout((int) config('douyin.connect_timeout', 5))
                ->timeout((int) config('douyin.timeout', 10))
                ->withHeaders($this->browserHeaders($canonicalUrl))
                ->retry(2, 300, throw: false)
                ->get($canonicalUrl);
        } catch (ConnectionException $e) {
            $this->log()->warning('fetch.connection_error', [
                'video_id' => $videoId,
                'error'    => $e->getMessage(),
            ]);
            throw ResolverException::timeout();
        }

        $status = $response->status();

        if ($status === 404) {
            $this->log()->info('fetch.404', ['video_id' => $videoId]);
            throw new VideoNotFoundException($videoId);
        }

        if ($status === 403 || $status === 401) {
            $this->log()->warning('fetch.blocked', [
                'video_id' => $videoId,
                'status'   => $status,
            ]);
            throw new DouyinException(ErrorCode::VIDEO_UNAVAILABLE, ['status' => $status]);
        }

        if (! $response->successful()) {
            $this->log()->warning('fetch.http_error', [
                'video_id' => $videoId,
                'status'   => $status,
            ]);
            throw ResolverException::remoteError($status);
        }

        $html = $response->body();

        if (strlen($html) < 1000) {
            $this->log()->info('fetch.short_body', [
                'video_id' => $videoId,
                'length'   => strlen($html),
            ]);
            throw ResolverException::sourceNotFound();
        }

        return $html;
    }

    /**
     * @return array<string,string>
     */
    private function browserHeaders(?string $referer = null): array
    {
        $headers = [
            'User-Agent'      => (string) config('douyin.user_agent'),
            'Accept'          => 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
            'Accept-Language' => 'zh-CN,zh;q=0.9,en;q=0.8',
            'Cache-Control'   => 'no-cache',
            'Pragma'          => 'no-cache',
            'Upgrade-Insecure-Requests' => '1',
        ];

        if ($referer) {
            $headers['Referer'] = $referer;
        }

        return $headers;
    }

    // -----------------------------------------------------------------
    // Embedded JSON parsing
    // -----------------------------------------------------------------

    private function parseEmbeddedJson(string $html): ?array
    {
        if (preg_match('#<script[^>]+id="__UNIVERSAL_DATA_FOR_REHYDRATION__"[^>]*>(.+?)</script>#s', $html, $m) === 1) {
            $data = json_decode(trim($m[1]), true);
            if (is_array($data)) return $data;
        }

        if (preg_match('#<script[^>]+id="RENDER_DATA"[^>]*>(.+?)</script>#s', $html, $m) === 1) {
            $decoded = urldecode(trim($m[1]));
            $data = json_decode($decoded, true);
            if (is_array($data)) return $data;
        }

        if (preg_match('#window\._ROUTER_DATA\s*=\s*(\{.+?\})\s*;?\s*</script>#s', $html, $m) === 1) {
            $data = json_decode(trim($m[1]), true);
            if (is_array($data)) return $data;
        }

        return null;
    }

    private function findItemStruct(array $payload): ?array
    {
        $paths = [
            ['__DEFAULT_SCOPE__', 'webapp.video-detail', 'itemInfo', 'itemStruct'],
            ['__DEFAULT_SCOPE__', 'webapp.video-detail', 'videoInfo', 'itemStruct'],
            ['app', 'videoDetail', 'videoInfo', 'itemStruct'],
            ['app', 'videoDetail', 'itemStruct'],
        ];

        foreach ($paths as $path) {
            $value = $this->arrayGet($payload, $path);
            if (is_array($value) && ! empty($value['aweme_id'])) {
                return $value;
            }
        }

        return $this->deepFindItemStruct($payload);
    }

    private function deepFindItemStruct(array $node): ?array
    {
        if (isset($node['aweme_id'], $node['video']) && is_array($node['video'])) {
            return $node;
        }

        foreach ($node as $value) {
            if (is_array($value)) {
                $found = $this->deepFindItemStruct($value);
                if ($found !== null) return $found;
            }
        }

        return null;
    }

    private function arrayGet(array $arr, array $path): mixed
    {
        $current = $arr;
        foreach ($path as $key) {
            if (! is_array($current) || ! array_key_exists($key, $current)) {
                return null;
            }
            $current = $current[$key];
        }
        return $current;
    }

    // -----------------------------------------------------------------
    // Legacy iesdouyin API fallback
    // -----------------------------------------------------------------

    private function fetchViaIesdouyinApi(string $videoId): ?array
    {
        $url = 'https://www.iesdouyin.com/web/api/v2/aweme/iteminfo/?item_ids=' . rawurlencode($videoId);

        try {
            $response = Http::connectTimeout((int) config('douyin.connect_timeout', 5))
                ->timeout((int) config('douyin.timeout', 10))
                ->withHeaders([
                    'User-Agent' => (string) config('douyin.user_agent'),
                    'Accept' => 'application/json, text/plain, */*',
                    'Referer' => 'https://www.douyin.com/',
                ])
                ->get($url);
        } catch (ConnectionException $e) {
            return null;
        }

        $body = $response->body();
        if (strlen($body) < 20) return null;

        $json = json_decode($body, true);
        if (! is_array($json)) return null;

        $list = $json['item_list'] ?? null;
        if (is_array($list) && isset($list[0]) && is_array($list[0]) && ! empty($list[0]['aweme_id'])) {
            return $list[0];
        }

        return null;
    }

    // -----------------------------------------------------------------
    // DTO building
    // -----------------------------------------------------------------

    private function buildResolvedMedia(string $videoId, string $canonicalUrl, array $item): ResolvedMedia
    {
        $title  = is_string($item['desc'] ?? null) ? trim($item['desc']) : null;
        $author = is_array($item['author'] ?? null) ? ($item['author']['nickname'] ?? null) : null;

        $video    = is_array($item['video'] ?? null) ? $item['video'] : [];
        $duration = isset($video['duration']) && is_numeric($video['duration'])
            ? (int) round(((int) $video['duration']) / 1000)
            : null;

        $thumbnail = $this->firstUrl($video['cover']['url_list'] ?? [])
            ?? $this->firstUrl($video['origin_cover']['url_list'] ?? [])
            ?? $this->firstUrl($video['dynamic_cover']['url_list'] ?? []);

        $sources = $this->extractSources($video, $duration);

        return new ResolvedMedia(
            platform:  'douyin',
            videoId:   $videoId,
            sourceUrl: $canonicalUrl,
            title:     $title,
            author:    $author,
            thumbnail: $thumbnail,
            duration:  $duration,
            type:      MediaType::VIDEO,
            sources:   $sources,
        );
    }

    /**
     * @return MediaSource[]
     */
    private function extractSources(array $video, ?int $duration): array
    {
        $sources = [];

        foreach ((array) ($video['play_addr']['url_list'] ?? []) as $url) {
            if (! is_string($url) || $url === '') continue;
            $sources[] = $this->makeSource($url, false, $duration, $video['play_addr']['width'] ?? null, $video['play_addr']['height'] ?? null);
        }

        foreach ((array) ($video['download_addr']['url_list'] ?? []) as $url) {
            if (! is_string($url) || $url === '') continue;
            $sources[] = $this->makeSource($url, true, $duration, $video['download_addr']['width'] ?? null, $video['download_addr']['height'] ?? null);
        }

        $uri = $video['play_addr']['uri'] ?? $video['uri'] ?? null;
        if (is_string($uri) && $uri !== '') {
            $sources[] = new MediaSource(
                url: 'https://aweme.snssdk.com/aweme/v1/play/?video_id=' . rawurlencode($uri) . '&ratio=1080p&line=0',
                type: MediaType::VIDEO,
                quality: MediaQuality::ORIGINAL,
                watermark: false,
                mime: 'video/mp4',
                width: null,
                height: null,
                bitrate: null,
                estimatedSize: null,
                duration: $duration,
            );
        }

        foreach ((array) ($video['bit_rate'] ?? []) as $rate) {
            if (! is_array($rate)) continue;
            $urls = (array) ($rate['play_addr']['url_list'] ?? []);
            $bitrate  = isset($rate['bit_rate']) && is_numeric($rate['bit_rate']) ? (int) $rate['bit_rate'] : null;
            $width    = isset($rate['play_addr']['width']) ? (int) $rate['play_addr']['width'] : null;
            $height   = isset($rate['play_addr']['height']) ? (int) $rate['play_addr']['height'] : null;
            $quality  = $this->qualityFromDimensions($width, $height);

            foreach ($urls as $url) {
                if (! is_string($url) || $url === '') continue;
                $sources[] = new MediaSource(
                    url: $url,
                    type: MediaType::VIDEO,
                    quality: $quality,
                    watermark: false,
                    mime: 'video/mp4',
                    width: $width,
                    height: $height,
                    bitrate: $bitrate,
                    estimatedSize: null,
                    duration: $duration,
                );
            }
        }

        $seen = [];
        $unique = [];
        foreach ($sources as $source) {
            if (isset($seen[$source->url])) continue;
            $seen[$source->url] = true;
            $unique[] = $source;
        }

        return $unique;
    }

    private function makeSource(string $url, bool $watermark, ?int $duration, mixed $width, mixed $height): MediaSource
    {
        $w = is_numeric($width)  ? (int) $width  : null;
        $h = is_numeric($height) ? (int) $height : null;

        return new MediaSource(
            url: $url,
            type: MediaType::VIDEO,
            quality: $this->qualityFromDimensions($w, $h),
            watermark: $watermark,
            mime: 'video/mp4',
            width: $w,
            height: $h,
            bitrate: null,
            estimatedSize: null,
            duration: $duration,
        );
    }

    private function qualityFromDimensions(?int $width, ?int $height): MediaQuality
    {
        if ($height === null) return MediaQuality::UNKNOWN;

        return match (true) {
            $height >= 1080 => MediaQuality::FULL_HD,
            $height >= 720  => MediaQuality::HD,
            $height > 0     => MediaQuality::SD,
            default         => MediaQuality::UNKNOWN,
        };
    }

    private function firstUrl(array $list): ?string
    {
        foreach ($list as $candidate) {
            if (is_string($candidate) && $candidate !== '') return $candidate;
        }
        return null;
    }

    /**
     * Strip query string from URLs before logging to avoid accidentally
     * leaking session tokens or share signatures.
     */
    private function redactUrl(string $url): string
    {
        $parts = parse_url($url);
        if (! is_array($parts)) return '[redacted]';
        $host = $parts['host'] ?? '';
        $path = $parts['path'] ?? '';
        return "{$host}{$path}";
    }
}