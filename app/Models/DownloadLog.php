<?php

namespace App\Models;

use App\Enums\DownloadStatus;
use App\Enums\MediaQuality;
use App\Enums\MediaType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DownloadLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'ip_hash', 'url', 'platform', 'video_id', 'title', 'author',
        'status', 'media_type', 'quality', 'file_size',
        'error_code', 'resolution_ms',
    ];

    protected function casts(): array
    {
        return [
            'status'        => DownloadStatus::class,
            'media_type'    => MediaType::class,
            'quality'       => MediaQuality::class,
            'file_size'     => 'integer',
            'resolution_ms' => 'integer',
        ];
    }
}