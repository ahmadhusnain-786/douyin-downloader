<?php

namespace App\DTOs;

use App\Enums\MediaQuality;
use App\Enums\MediaType;

final readonly class MediaSource
{
    public function __construct(
        public string $url,
        public MediaType $type,
        public MediaQuality $quality,
        public bool $watermark,
        public string $mime,
        public ?int $width = null,
        public ?int $height = null,
        public ?int $bitrate = null,
        public ?int $estimatedSize = null,
        public ?int $duration = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'url'            => $this->url,
            'type'           => $this->type->value,
            'quality'        => $this->quality->value,
            'quality_label'  => $this->quality->label(),
            'watermark'      => $this->watermark,
            'mime'           => $this->mime,
            'width'          => $this->width,
            'height'         => $this->height,
            'bitrate'        => $this->bitrate,
            'estimated_size' => $this->estimatedSize,
            'duration'       => $this->duration,
        ];
    }
}