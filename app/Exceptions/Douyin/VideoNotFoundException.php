<?php

namespace App\Exceptions\Douyin;

use App\Enums\ErrorCode;

class VideoNotFoundException extends DouyinException
{
    public function __construct(string $videoId = '')
    {
        parent::__construct(
            ErrorCode::VIDEO_NOT_FOUND,
            ['video_id' => $videoId],
        );
    }
}