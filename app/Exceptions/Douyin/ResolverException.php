<?php

namespace App\Exceptions\Douyin;

use App\Enums\ErrorCode;

class ResolverException extends DouyinException
{
    public static function timeout(): self
    {
        return new self(ErrorCode::REMOTE_TIMEOUT);
    }

    public static function remoteError(int $status): self
    {
        return new self(ErrorCode::REMOTE_SERVER_ERROR, ['status' => $status]);
    }

    public static function sourceNotFound(): self
    {
        return new self(ErrorCode::SOURCE_NOT_FOUND);
    }
}