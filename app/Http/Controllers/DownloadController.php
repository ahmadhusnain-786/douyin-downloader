<?php

namespace App\Http\Controllers;

use App\Models\DownloadLog;
use App\Enums\DownloadStatus;
use App\DTOs\MediaSource;
use App\DTOs\ResolvedMedia;
use App\Enums\MediaQuality;
use App\Enums\MediaType;
use App\Exceptions\Douyin\DouyinException;
use App\Services\Douyin\DouyinResolver;
use App\Services\Douyin\DouyinUrlParser;
use App\Services\Media\MediaCacheService;
use App\Services\Media\MediaDownloadService;
use App\Services\Security\DownloadTokenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadController extends Controller
{
    public function __construct(
        private readonly DouyinUrlParser $parser,
        private readonly DouyinResolver $resolver,
        private readonly MediaCacheService $cache,
        private readonly MediaDownloadService $media,
        private readonly DownloadTokenService $tokens,
    ) {}

    public function resolve(Request $request): JsonResponse
    {
        if (\App\Models\Setting::get('maintenance_mode', false)) {
            return response()->json([
                'ok'      => false,
                'code'    => 'MAINTENANCE',
                'message' => "We're performing maintenance. Please try again shortly.",
            ], 503);
        }
        $data = $request->validate([
            'url' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        try {
            $normalized = $this->parser->extract($data['url']);
        } catch (DouyinException $e) {
            return response()->json([
                'ok'      => false,
                'code'    => $e->errorCode->value,
                'message' => $e->getMessage(),
            ], 200);
        }

        // Phase 14: cache the resolver output for MEDIA_CACHE_TTL seconds.
        $cacheKey = 'resolved:' . hash('sha256', $normalized);
        $cacheTtl = (int) config('douyin.media_cache_ttl', 600);

        try {
            $resolvedArray = Cache::remember(
                $cacheKey,
                $cacheTtl,
                fn () => $this->resolver->resolve($normalized)->toArray()
            );
        } catch (DouyinException $e) {
            return response()->json([
                'ok'      => false,
                'code'    => $e->errorCode->value,
                'message' => $e->getMessage(),
            ], 200);
        } catch (\Throwable $e) {
            Log::warning('download.resolve.unexpected', [
                'error' => $e->getMessage(),
                'class' => get_class($e),
            ]);

            return response()->json([
                'ok'      => false,
                'code'    => 'TEMPORARY_FAILURE',
                'message' => 'Something went wrong. Please try again.',
            ], 200);
        }
    
                // Log the successful resolve
        try {
            DownloadLog::create([
                'ip_hash'       => hash('sha256', $request->ip()),
                'url'           => $normalized,
                'platform'      => 'douyin',
                'video_id'      => $resolvedArray['video_id'] ?? null,
                'title'         => $resolvedArray['title'] ?? null,
                'author'        => $resolvedArray['author'] ?? null,
                'status'        => DownloadStatus::SUCCESS,
                'media_type'    => 'video',
                'quality'       => 'original',
                'resolution_ms' => 0,
            ]);
        } catch (\Throwable $e) {
            \Log::warning('Failed to log download', ['error' => $e->getMessage()]);
        }

        $resolved = $this->arrayToResolvedMedia($resolvedArray);

        $storeKey = $this->cache->store($resolved);

        $safeSources = [];
        foreach ($resolved->sources as $index => $src) {
            $safeSources[] = [
                'index'          => $index,
                'quality'        => $src->quality->value,
                'quality_label'  => $src->quality->label(),
                'watermark'      => $src->watermark,
                'mime'           => $src->mime,
                'width'          => $src->width,
                'height'         => $src->height,
                'estimated_size' => $src->estimatedSize,
                'duration'       => $src->duration,
                'token'          => $this->tokens->issue($storeKey, $index),
            ];
        }

        $hasWatermarkFree = false;
        foreach ($resolved->sources as $src) {
            if (! $src->watermark) {
                $hasWatermarkFree = true;
                break;
            }
        }

        return response()->json([
            'ok'    => true,
            'video' => [
                'video_id'           => $resolved->videoId,
                'title'              => $resolved->title,
                'author'             => $resolved->author,
                'thumbnail'          => $resolved->thumbnail,
                'duration'           => $resolved->duration,
                'type'               => $resolved->type->value,
                'has_watermark_free' => $hasWatermarkFree,
                'sources'            => $safeSources,
            ],
        ]);
    }

    public function download(string $token): StreamedResponse
    {
        $payload = $this->tokens->verify($token);

        if ($payload === null) {
            abort(403, 'This download link has expired or is invalid. Please resolve the video again.');
        }

        $source = $this->cache->sourceAt($payload['cache_key'], $payload['index']);

        if ($source === null) {
            abort(404, 'This download is no longer available. Please resolve the video again.');
        }

        $data     = $this->cache->get($payload['cache_key']);
        $videoId  = (string) ($data['video_id'] ?? 'unknown');
        $quality  = $source->quality->value;
        $wm       = $source->watermark ? '-wm' : '';

        $filename = sprintf('douyin-video-%s-%s%s.mp4', $videoId, $quality, $wm);

        return $this->media->stream($source, $filename);
    }

    /**
     * Rebuild a ResolvedMedia DTO from a cached array.
     *
     * @param  array<string,mixed>  $data
     */
    private function arrayToResolvedMedia(array $data): ResolvedMedia
    {
        $sources = [];
        foreach ((array) ($data['sources'] ?? []) as $src) {
            $sources[] = new MediaSource(
                url:           (string) ($src['url'] ?? ''),
                type:          MediaType::from($src['type'] ?? 'video'),
                quality:       MediaQuality::from($src['quality'] ?? 'unknown'),
                watermark:     (bool) ($src['watermark'] ?? false),
                mime:          (string) ($src['mime'] ?? 'video/mp4'),
                width:         isset($src['width'])  && $src['width']  !== null ? (int) $src['width']  : null,
                height:        isset($src['height']) && $src['height'] !== null ? (int) $src['height'] : null,
                bitrate:       isset($src['bitrate']) ? (int) $src['bitrate'] : null,
                estimatedSize: isset($src['estimated_size']) ? (int) $src['estimated_size'] : null,
                duration:      isset($src['duration']) ? (int) $src['duration'] : null,
            );
        }

        return new ResolvedMedia(
            platform:  (string) ($data['platform'] ?? 'douyin'),
            videoId:   (string) ($data['video_id'] ?? ''),
            sourceUrl: (string) ($data['source_url'] ?? ''),
            title:     $data['title']     ?? null,
            author:    $data['author']    ?? null,
            thumbnail: $data['thumbnail'] ?? null,
            duration:  isset($data['duration']) ? (int) $data['duration'] : null,
            type:      MediaType::from($data['type'] ?? 'video'),
            sources:   $sources,
        );
    }
}