<?php

namespace App\Exceptions\Douyin;

use App\Enums\ErrorCode;
use RuntimeException;

class DouyinException extends RuntimeException
{
    /**
     * NOTE: We deliberately do NOT name this property `$code`.
     * PHP's base Exception class already declares a protected `$code` property
     * (used by getCode()), and a subclass cannot shadow it with a public
     * promoted property — you get "Cannot access protected property".
     */
    public function __construct(
        public readonly ErrorCode $errorCode,
        public readonly array $context = [],
        ?string $message = null,
    ) {
        parent::__construct($message ?? $errorCode->message());
    }

    public static function make(ErrorCode $errorCode, array $context = []): self
    {
        return new self($errorCode, $context);
    }
}