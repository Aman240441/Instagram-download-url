<?php

namespace App\Services\Platform;

class MediaMetadataDTO
{
    public function __construct(
        public string $platform,
        public string $platformName,
        public ?string $mediaId,
        public string $mediaType, // video, audio, image, carousel
        public string $title,
        public ?string $creator,
        public ?string $thumbnailUrl,
        public ?int $duration,
        public ?int $width,
        public ?int $height,
        public ?string $aspectRatio,
        public string $eligibility, // supported, restricted, unavailable
        public ?string $eligibilityReason = null,
        public array $formats = [],
        public array $audioStreams = [],
        public array $carouselItems = [],
        public array $metadata = [],
        public ?string $normalizedUrl = null,
    ) {}

    public static function computeAspectRatio(?int $width, ?int $height): ?string
    {
        if (!$width || !$height || $width <= 0 || $height <= 0) {
            return null;
        }
        $gcd = function (int $a, int $b) use (&$gcd): int {
            return $b === 0 ? $a : $gcd($b, $a % $b);
        };
        $divisor = $gcd($width, $height);
        return ($width / $divisor) . ':' . ($height / $divisor);
    }

    public function toArray(): array
    {
        return [
            'platform' => $this->platform,
            'platform_name' => $this->platformName,
            'media_id' => $this->mediaId,
            'media_type' => $this->mediaType,
            'title' => $this->title,
            'creator' => $this->creator,
            'thumbnail' => $this->thumbnailUrl,
            'duration' => $this->duration,
            'width' => $this->width,
            'height' => $this->height,
            'aspect_ratio' => $this->aspectRatio ?? self::computeAspectRatio($this->width, $this->height),
            'eligibility' => $this->eligibility,
            'eligibility_reason' => $this->eligibilityReason,
            'formats' => $this->formats,
            'audio_streams' => $this->audioStreams,
            'carousel_items' => $this->carouselItems,
            'metadata' => $this->metadata,
            'normalized_url' => $this->normalizedUrl,
        ];
    }
}
