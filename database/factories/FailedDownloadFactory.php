<?php

namespace Database\Factories;

use App\Models\FailedDownload;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FailedDownload>
 */
class FailedDownloadFactory extends Factory
{
    protected $model = FailedDownload::class;

    public function definition(): array
    {
        return [
            'url'           => 'https://www.douyin.com/video/' . fake()->numerify('###############'),
            'video_id'      => fake()->numerify('###############'),
            'error_code'    => 'REMOTE_TIMEOUT',
            'error_message' => 'Upstream request timed out.',
            'context'       => ['host' => 'douyin.com'],
        ];
    }
}