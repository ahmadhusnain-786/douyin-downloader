<?php

namespace App\Enums;

enum MediaType: string
{
    case VIDEO = 'video';
    case IMAGE = 'image';
    case AUDIO = 'audio';

    public function mimeDefault(): string
    {
        return match ($this) {
            self::VIDEO => 'video/mp4',
            self::IMAGE => 'image/jpeg',
            self::AUDIO => 'audio/mpeg',
        };
    }
}