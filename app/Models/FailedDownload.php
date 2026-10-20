<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FailedDownload extends Model
{
    use HasFactory;

    protected $fillable = [
        'url', 'video_id', 'error_code', 'error_message', 'context',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
        ];
    }
}