<?php

namespace App\Services\Platform;

class DailymotionAdapter extends AbstractPlatformAdapter
{
    public function getSlug(): string
    {
        return 'dailymotion';
    }

    public function getName(): string
    {
        return 'Dailymotion';
    }

    public function getDefaultIntegrationStatus(): string
    {
        return 'supported';
    }

    public function matches(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return (bool) preg_match('/^(?:www\.)?(?:dailymotion\.com|dai\.ly)$/i', $host);
    }

    public function extractMediaId(string $url): ?string
    {
        if (preg_match('#(?:dailymotion\.com/video/|dai\.ly/)([a-zA-Z0-9]+)#i', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    public function analyze(string $url): MediaMetadataDTO
    {
        $normalized = $this->normalizeUrl($url);
        $mediaId = $this->extractMediaId($normalized);

        $ytdlp = $this->tryYtdlpMetadata($normalized);
        if ($ytdlp) {
            return $this->buildDtoFromYtdlp($ytdlp, $normalized);
        }

        $oembed = $this->fetchOembed('https://www.dailymotion.com/services/oembed', $normalized);

        return new MediaMetadataDTO(
            platform: 'dailymotion',
            platformName: 'Dailymotion',
            mediaId: $mediaId,
            mediaType: 'video',
            title: (string) ($oembed['title'] ?? 'Dailymotion Video'),
            creator: $oembed['author_name'] ?? null,
            thumbnailUrl: $oembed['thumbnail_url'] ?? null,
            duration: null,
            width: isset($oembed['width']) ? (int) $oembed['width'] : null,
            height: isset($oembed['height']) ? (int) $oembed['height'] : null,
            aspectRatio: MediaMetadataDTO::computeAspectRatio(
                isset($oembed['width']) ? (int) $oembed['width'] : null,
                isset($oembed['height']) ? (int) $oembed['height'] : null
            ),
            eligibility: 'restricted',
            eligibilityReason: 'Official metadata and embedded playback are available. Direct file downloading is not permitted for this platform without authorized API access.',
            formats: ['video_audio' => [], 'video_only' => [], 'audio_only' => [], 'image' => []],
            metadata: ['embed_url' => $mediaId ? "https://www.dailymotion.com/embed/video/{$mediaId}" : null],
            normalizedUrl: $normalized,
        );
    }
}
