<?php

namespace App\Services\Douyin;

use App\DTOs\MediaSource;
use App\Enums\MediaQuality;

class DouyinMediaSelector
{
    /**
     * Rank sources from best to worst.
     *
     * Priority order (higher = better):
     *   1. Watermark-free beats watermarked
     *   2. Higher quality enum rank beats lower (ORIGINAL > FULL_HD > HD > SD)
     *   3. Higher resolution (width × height) beats lower
     *   4. Higher bitrate beats lower
     *   5. video/mp4 beats other mime types (better compatibility)
     *
     * @param  MediaSource[]  $sources
     * @return MediaSource[]
     */
    public function rank(array $sources): array
    {
        usort($sources, function (MediaSource $a, MediaSource $b): int {
            return $this->score($b) <=> $this->score($a);
        });

        return $sources;
    }

    /**
     * Return the single best source, or null if the list is empty.
     *
     * @param  MediaSource[]  $sources
     */
    public function best(array $sources): ?MediaSource
    {
        $ranked = $this->rank($sources);

        return $ranked[0] ?? null;
    }

    /**
     * Compute a numeric score. Higher = better.
     * Score is a weight-sum, so categories don't collide.
     */
    private function score(MediaSource $source): int
    {
        $score = 0;

        // 1. Watermark-free bonus: +1,000,000
        if (! $source->watermark) {
            $score += 1_000_000;
        }

        // 2. Quality rank: ×1,000
        //    ORIGINAL = 100, FULL_HD = 90, HD = 70, SD = 50, UNKNOWN = 10
        $score += $source->quality->rank() * 1_000;

        // 3. Resolution: capped contribution
        if ($source->width && $source->height) {
            $megapixels = ($source->width * $source->height) / 1_000_000;
            $score += (int) round($megapixels * 10); // 1080p ≈ 21 pts, 720p ≈ 9 pts
        }

        // 4. Bitrate bonus: capped at 999
        if ($source->bitrate) {
            $score += min((int) ($source->bitrate / 100_000), 999);
        }

        // 5. MP4 bonus: +500
        if (strtolower($source->mime) === 'video/mp4') {
            $score += 500;
        }

        return $score;
    }
}