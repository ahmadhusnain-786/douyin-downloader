<?php

namespace App\Exceptions\Douyin;

use App\Enums\ErrorCode;

class InvalidUrlException extends DouyinException
{
    public function __construct(string $reason = '')
    {
        parent::__construct(
            ErrorCode::INVALID_URL,
            ['reason' => $reason],
        );
    }
}