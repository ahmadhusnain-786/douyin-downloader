<?php

namespace App\Services\Douyin;

use App\DTOs\MediaSource;
use App\DTOs\ResolvedMedia;
use App\Enums\MediaQuality;
use App\Enums\MediaType;

/**
 * =============================================================
 *  DEMO MODE RESOLVER
 * =============================================================
 *
 * This class returns FAKE but realistic-looking video data so we can
 * build and test the entire website without needing to reach Douyin.
 *
 * It is used only when DOUYIN_USE_MOCK=true in the .env file.
 *
 * When you deploy to a server that CAN reach Douyin, set
 * DOUYIN_USE_MOCK=false and the real DouyinResolver takes over.
 *
 * The video files used here are public, safe test videos. No Douyin
 * content is used.
 * =============================================================
 */
class MockDouyinResolver
{
    /**
     * Sample test videos — public, safe, small.
     * Used so the download engine can be tested end-to-end.
     */
    private const SAMPLE_VIDEOS = [
        'original' => 'https://test-videos.co.uk/vids/bigbuckbunny/mp4/h264/1080/Big_Buck_Bunny_1080_10s_5MB.mp4',
        'full_hd'  => 'https://test-videos.co.uk/vids/bigbuckbunny/mp4/h264/720/Big_Buck_Bunny_720_10s_1MB.mp4',
        'hd'       => 'https://test-videos.co.uk/vids/bigbuckbunny/mp4/h264/720/Big_Buck_Bunny_720_10s_1MB.mp4',
        'sd'       => 'https://test-videos.co.uk/vids/bigbuckbunny/mp4/h264/360/Big_Buck_Bunny_360_10s_1MB.mp4',
    ];

    public function __construct(
        private readonly DouyinUrlParser $parser,
    ) {}

    public function resolve(string $normalizedUrl): ResolvedMedia
    {
        // Extract the real video ID from the URL so it feels authentic.
        $videoId = $this->parser->extractVideoId($normalizedUrl) ?? '0000000000000000000';

        // Realistic Chinese title.
        $title = '测试视频 - Demo Mode is on. 这是一个示例视频。';

        $author = 'Demo Creator';

        // Reliable placeholder image service.
        $thumbnail = 'https://picsum.photos/seed/' . substr($videoId, -6) . '/720/1280';

        $sources = [
            new MediaSource(
                url: self::SAMPLE_VIDEOS['original'],
                type: MediaType::VIDEO,
                quality: MediaQuality::ORIGINAL,
                watermark: false,
                mime: 'video/mp4',
                width: 1920,
                height: 1080,
                bitrate: 2000000,
                estimatedSize: 5242880,
                duration: 10,
            ),
            new MediaSource(
                url: self::SAMPLE_VIDEOS['full_hd'],
                type: MediaType::VIDEO,
                quality: MediaQuality::FULL_HD,
                watermark: false,
                mime: 'video/mp4',
                width: 1280,
                height: 720,
                bitrate: 1000000,
                estimatedSize: 1048576,
                duration: 10,
            ),
            new MediaSource(
                url: self::SAMPLE_VIDEOS['sd'],
                type: MediaType::VIDEO,
                quality: MediaQuality::SD,
                watermark: true,
                mime: 'video/mp4',
                width: 640,
                height: 360,
                bitrate: 500000,
                estimatedSize: 1048576,
                duration: 10,
            ),
        ];

        return new ResolvedMedia(
            platform:  'douyin',
            videoId:   $videoId,
            sourceUrl: $normalizedUrl,
            title:     $title,
            author:    $author,
            thumbnail: $thumbnail,
            duration:  10,
            type:      MediaType::VIDEO,
            sources:   $sources,
        );
    }
}