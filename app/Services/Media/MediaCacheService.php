<?php

namespace App\Services\Media;

use App\DTOs\MediaSource;
use App\DTOs\ResolvedMedia;
use App\Enums\MediaQuality;
use App\Enums\MediaType;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class MediaCacheService
{
    private const TTL_SECONDS = 600; // 10 minutes

    /**
     * Store a ResolvedMedia in the cache and return a short key.
     * The key is what the frontend receives; it never sees upstream URLs.
     */
    public function store(ResolvedMedia $media): string
    {
        $key = 'mc:' . Str::random(24);

        Cache::put($key, $media->toArray(), self::TTL_SECONDS);

        return $key;
    }

    /**
     * Retrieve a stored ResolvedMedia as an array, or null if expired.
     *
     * @return array<string,mixed>|null
     */
    public function get(string $key): ?array
    {
        if (! preg_match('#^mc:[A-Za-z0-9]{24}$#', $key)) {
            return null;
        }

        $data = Cache::get($key);

        return is_array($data) ? $data : null;
    }

    /**
     * Rebuild a MediaSource from the cached array by index.
     */
    public function sourceAt(string $key, int $index): ?MediaSource
    {
        $data = $this->get($key);

        if ($data === null || ! isset($data['sources'][$index])) {
            return null;
        }

        $src = $data['sources'][$index];

        return new MediaSource(
            url:        (string) ($src['url'] ?? ''),
            type:       MediaType::from($src['type'] ?? 'video'),
            quality:    MediaQuality::from($src['quality'] ?? 'unknown'),
            watermark:  (bool) ($src['watermark'] ?? false),
            mime:       (string) ($src['mime'] ?? 'video/mp4'),
            width:      isset($src['width'])  && $src['width']  !== null ? (int) $src['width']  : null,
            height:     isset($src['height']) && $src['height'] !== null ? (int) $src['height'] : null,
            bitrate:    isset($src['bitrate']) ? (int) $src['bitrate'] : null,
            estimatedSize: isset($src['estimated_size']) ? (int) $src['estimated_size'] : null,
            duration:   isset($src['duration']) ? (int) $src['duration'] : null,
        );
    }
}