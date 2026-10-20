<?php

namespace App\DTOs;

use App\Enums\MediaType;

final readonly class ResolvedMedia
{
    /**
     * @param  MediaSource[]  $sources
     */
    public function __construct(
        public string $platform,
        public string $videoId,
        public string $sourceUrl,
        public ?string $title = null,
        public ?string $author = null,
        public ?string $thumbnail = null,
        public ?int $duration = null,
        public MediaType $type = MediaType::VIDEO,
        public array $sources = [],
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'platform'  => $this->platform,
            'video_id'  => $this->videoId,
            'title'     => $this->title,
            'author'    => $this->author,
            'thumbnail' => $this->thumbnail,
            'duration'  => $this->duration,
            'type'      => $this->type->value,
            'sources'   => array_map(fn (MediaSource $s) => $s->toArray(), $this->sources),
        ];
    }
}