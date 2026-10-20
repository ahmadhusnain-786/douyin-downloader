<?php

namespace Database\Factories;

use App\Models\MediaCache;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MediaCache>
 */
class MediaCacheFactory extends Factory
{
    protected $model = MediaCache::class;

    public function definition(): array
    {
        $videoId = fake()->numerify('###############');

        return [
            'video_id'      => $videoId,
            'source_url'    => "https://www.douyin.com/video/{$videoId}",
            'title'         => fake()->sentence(6),
            'author'        => fake()->userName(),
            'thumbnail_url' => fake()->imageUrl(720, 1280),
            'media_type'    => 'video',
            'quality'       => 'hd',
            'sources'       => [
                [
                    'url'       => fake()->url() . '.mp4',
                    'quality'   => 'hd',
                    'watermark' => false,
                    'mime'      => 'video/mp4',
                ],
            ],
            'duration'      => fake()->numberBetween(5, 180),
            'expires_at'    => now()->addMinutes(10),
        ];
    }
}