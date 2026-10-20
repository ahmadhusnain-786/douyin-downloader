<?php

namespace App\Exceptions\Douyin;

use App\Enums\ErrorCode;

class UnsupportedUrlException extends DouyinException
{
    public function __construct(string $reason = '')
    {
        parent::__construct(
            ErrorCode::UNSUPPORTED_URL,
            ['reason' => $reason],
        );
    }
}