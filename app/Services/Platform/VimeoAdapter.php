<?php

namespace App\Services\Platform;

use App\Services\Media\FormatSelectionService;
use RuntimeException;

class VimeoAdapter extends AbstractPlatformAdapter
{
    public function getSlug(): string
    {
        return 'vimeo';
    }

    public function getName(): string
    {
        return 'Vimeo';
    }

    public function getDefaultIntegrationStatus(): string
    {
        return 'supported';
    }

    public function matches(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return (bool) preg_match('/^(?:www\.|player\.)?vimeo\.com$/i', $host);
    }

    public function extractMediaId(string $url): ?string
    {
        if (preg_match('#vimeo\.com/(?:video/)?(\d+)#i', $url, $m)) {
            return $m[1];
        }
        return null;
    }

    public function analyze(string $url): MediaMetadataDTO
    {
        $normalized = $this->normalizeUrl($url);
        $mediaId = $this->extractMediaId($normalized);
        $oembed = $this->fetchOembed('https://vimeo.com/api/oembed.json', $normalized);

        if (!$oembed && !$mediaId) {
            throw new RuntimeException('Unable to retrieve Vimeo video metadata. The video may be private or deleted.');
        }

        $rawVideo = [];
        $ytdlp = $this->tryYtdlpMetadata($normalized);
        if ($ytdlp) {
            return $this->buildDtoFromYtdlp($ytdlp, $normalized);
        }

        if ($mediaId) {
            try {
                $configResp = $this->httpClient->get("https://player.vimeo.com/video/{$mediaId}/config", [
                    'Accept' => 'application/json',
                    'Referer' => 'https://vimeo.com/',
                ], 12);
                if ($configResp['status'] === 200) {
                    $cfg = json_decode($configResp['body'], true);
                    $progressive = $cfg['request']['files']['progressive'] ?? [];
                    foreach ($progressive as $item) {
                        if (empty($item['url'])) {
                            continue;
                        }
                        $height = isset($item['height']) ? (int) $item['height'] : null;
                        $width = isset($item['width']) ? (int) $item['width'] : null;
                        $rawVideo[] = [
                            'id' => 'vimeo_' . ($item['quality'] ?? $height ?? uniqid()),
                            'quality_label' => FormatSelectionService::resolutionLabel($height),
                            'width' => $width,
                            'height' => $height,
                            'fps' => isset($item['fps']) ? (float) $item['fps'] : 30,
                            'codec' => 'h264',
                            'audio_codec' => 'aac',
                            'has_video' => true,
                            'has_audio' => true,
                            'format' => 'mp4',
                            'file_size' => null,
                            'url' => $item['url'],
                        ];
                    }
                }
            } catch (\Throwable) {
                // Player config may be restricted for domain-locked/private videos
            }
        }

        $formats = $this->formatSelection->buildCategorizedFormats('video', $rawVideo);
        $hasStreams = !empty($formats['video_audio']);

        return new MediaMetadataDTO(
            platform: 'vimeo',
            platformName: 'Vimeo',
            mediaId: $mediaId,
            mediaType: 'video',
            title: (string) ($oembed['title'] ?? 'Vimeo Video'),
            creator: $oembed['author_name'] ?? null,
            thumbnailUrl: $oembed['thumbnail_url'] ?? null,
            duration: isset($oembed['duration']) ? (int) $oembed['duration'] : null,
            width: isset($oembed['width']) ? (int) $oembed['width'] : null,
            height: isset($oembed['height']) ? (int) $oembed['height'] : null,
            aspectRatio: MediaMetadataDTO::computeAspectRatio(
                isset($oembed['width']) ? (int) $oembed['width'] : null,
                isset($oembed['height']) ? (int) $oembed['height'] : null
            ),
            eligibility: $hasStreams ? 'supported' : 'restricted',
            eligibilityReason: $hasStreams ? null : 'Metadata and official playback are available, but direct file downloading is restricted for this video.',
            formats: $formats,
            metadata: ['embed_url' => $mediaId ? "https://player.vimeo.com/video/{$mediaId}" : null],
            normalizedUrl: $normalized,
        );
    }
}
