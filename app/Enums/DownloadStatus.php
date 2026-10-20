<?php

namespace App\Enums;

enum DownloadStatus: string
{
    case PENDING   = 'pending';
    case RESOLVED  = 'resolved';
    case SUCCESS   = 'success';
    case FAILED    = 'failed';
    case EXPIRED   = 'expired';

    public function label(): string
    {
        return match ($this) {
            self::PENDING  => 'Pending',
            self::RESOLVED => 'Resolved',
            self::SUCCESS  => 'Successful',
            self::FAILED   => 'Failed',
            self::EXPIRED  => 'Expired',
        };
    }
}