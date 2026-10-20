<?php

namespace App\Enums;

enum MediaQuality: string
{
    case ORIGINAL = 'original';
    case FULL_HD  = 'full_hd';   // 1080p
    case HD       = 'hd';        // 720p
    case SD       = 'sd';        // 480p or below
    case UNKNOWN  = 'unknown';

    public function label(): string
    {
        return match ($this) {
            self::ORIGINAL => 'Original',
            self::FULL_HD  => 'Full HD',
            self::HD       => 'HD',
            self::SD       => 'SD',
            self::UNKNOWN  => 'Unknown',
        };
    }

    /**
     * Higher value = better quality. Used by the selector.
     */
    public function rank(): int
    {
        return match ($this) {
            self::ORIGINAL => 100,
            self::FULL_HD  => 90,
            self::HD       => 70,
            self::SD       => 50,
            self::UNKNOWN  => 10,
        };
    }
}