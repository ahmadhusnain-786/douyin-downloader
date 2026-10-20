<?php

namespace App\Enums;

enum ErrorCode: string
{
    case INVALID_URL                         = 'INVALID_URL';
    case UNSUPPORTED_URL                     = 'UNSUPPORTED_URL';
    case VIDEO_NOT_FOUND                     = 'VIDEO_NOT_FOUND';
    case VIDEO_PRIVATE                       = 'VIDEO_PRIVATE';
    case VIDEO_UNAVAILABLE                   = 'VIDEO_UNAVAILABLE';
    case SOURCE_NOT_FOUND                    = 'SOURCE_NOT_FOUND';
    case WATERMARK_FREE_SOURCE_NOT_AVAILABLE = 'WATERMARK_FREE_SOURCE_NOT_AVAILABLE';
    case RATE_LIMITED                        = 'RATE_LIMITED';
    case REMOTE_TIMEOUT                      = 'REMOTE_TIMEOUT';
    case REMOTE_SERVER_ERROR                 = 'REMOTE_SERVER_ERROR';
    case DOWNLOAD_FAILED                     = 'DOWNLOAD_FAILED';
    case TEMPORARY_FAILURE                   = 'TEMPORARY_FAILURE';
    case RESOLVER_DISABLED                   = 'RESOLVER_DISABLED';
    case FILE_TOO_LARGE                      = 'FILE_TOO_LARGE';

    public function message(): string
    {
        return match ($this) {
            self::INVALID_URL                         => 'That link does not look like a valid Douyin URL.',
            self::UNSUPPORTED_URL                     => 'This URL is not supported.',
            self::VIDEO_NOT_FOUND                     => 'We could not find that video.',
            self::VIDEO_PRIVATE                       => 'This video is private and cannot be downloaded.',
            self::VIDEO_UNAVAILABLE                   => 'This video is currently unavailable.',
            self::SOURCE_NOT_FOUND                    => 'No downloadable media was found for this post.',
            self::WATERMARK_FREE_SOURCE_NOT_AVAILABLE => 'Watermark-free source is not available for this video.',
            self::RATE_LIMITED                        => 'Too many requests. Please wait a moment and try again.',
            self::REMOTE_TIMEOUT                      => 'The source took too long to respond. Please try again.',
            self::REMOTE_SERVER_ERROR                 => 'The source returned an unexpected response.',
            self::DOWNLOAD_FAILED                     => 'The download could not be completed.',
            self::TEMPORARY_FAILURE                   => 'A temporary error occurred. Please try again.',
            self::RESOLVER_DISABLED                   => 'The downloader is currently disabled.',
            self::FILE_TOO_LARGE                      => 'This file exceeds the maximum allowed size.',
        };
    }
}