<?php

namespace Database\Factories;

use App\Enums\DownloadStatus;
use App\Enums\MediaQuality;
use App\Enums\MediaType;
use App\Models\DownloadLog;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DownloadLog>
 */
class DownloadLogFactory extends Factory
{
    protected $model = DownloadLog::class;

    public function definition(): array
    {
        return [
            'ip_hash'       => hash('sha256', fake()->ipv4()),
            'url'           => 'https://www.douyin.com/video/' . fake()->numerify('###############'),
            'platform'      => 'douyin',
            'video_id'      => fake()->numerify('###############'),
            'title'         => fake()->sentence(6),
            'author'        => fake()->userName(),
            'status'        => DownloadStatus::SUCCESS,
            'media_type'    => MediaType::VIDEO,
            'quality'       => MediaQuality::HD,
            'file_size'     => fake()->numberBetween(1_000_000, 50_000_000),
            'error_code'    => null,
            'resolution_ms' => fake()->numberBetween(200, 3000),
        ];
    }

    public function failed(): static
    {
        return $this->state(fn () => [
            'status'     => DownloadStatus::FAILED,
            'error_code' => 'VIDEO_NOT_FOUND',
            'quality'    => null,
            'file_size'  => null,
        ]);
    }
}