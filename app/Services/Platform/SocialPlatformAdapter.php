<?php

namespace App\Services\Platform;

use App\Services\Media\FfmpegService;
use App\Services\Media\FormatSelectionService;
use App\Services\Security\SafeHttpClient;
use App\Services\Security\UrlSecurityService;

class SocialPlatformAdapter extends AbstractPlatformAdapter
{
    public function __construct(
        UrlSecurityService $urlSecurity,
        SafeHttpClient $httpClient,
        FfmpegService $ffmpeg,
        FormatSelectionService $formatSelection,
        private readonly string $slug,
        private readonly string $name,
        private readonly string $defaultStatus,
        private readonly string $hostPattern,
        private readonly ?string $oembedEndpoint,
        private readonly string $restrictionNote,
        private readonly string $defaultMediaType = 'video',
    ) {
        parent::__construct($urlSecurity, $httpClient, $ffmpeg, $formatSelection);
    }

    public function getSlug(): string
    {
        return $this->slug;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getDefaultIntegrationStatus(): string
    {
        return $this->defaultStatus;
    }

    public function matches(string $url): bool
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return (bool) preg_match($this->hostPattern, $host);
    }

    public function extractMediaId(string $url): ?string
    {
        $path = trim((string) parse_url($url, PHP_URL_PATH), '/');
        if ($this->slug === 'youtube') {
            parse_str((string) parse_url($url, PHP_URL_QUERY), $q);
            if (!empty($q['v'])) {
                return (string) $q['v'];
            }
            if (preg_match('#(?:shorts|embed|live)/([a-zA-Z0-9_-]+)#', $path, $m)) {
                return $m[1];
            }
            if (str_contains((string) parse_url($url, PHP_URL_HOST), 'youtu.be') && $path !== '') {
                return explode('/', $path)[0];
            }
        }
        return $path !== '' ? substr(hash('sha256', $path), 0, 12) : null;
    }

    public function analyze(string $url): MediaMetadataDTO
    {
        $normalized = $this->normalizeUrl($url);

        // Resolve shortened URLs safely
        try {
            $headers = $this->httpClient->inspectHeaders($normalized, 10);
            $normalized = $this->normalizeUrl($headers['final_url']);
        } catch (\Throwable) {
            // Continue with original normalized URL
        }

        // Optional authorized yt-dlp extraction if configured by server admin
        $ytdlp = $this->tryYtdlpMetadata($normalized);
        if ($ytdlp) {
            return $this->buildDtoFromYtdlp($ytdlp, $normalized);
        }

        // Official oEmbed metadata where available
        $oembed = $this->oembedEndpoint ? $this->fetchOembed($this->oembedEndpoint, $normalized) : null;

        // Public OpenGraph fallback for public pages (without bypassing auth/CAPTCHA)
        $og = [];
        if (!$oembed) {
            try {
                $page = $this->httpClient->get($normalized, ['Accept' => 'text/html'], 10, 1_048_576);
                if ($page['status'] === 404) {
                    throw new \RuntimeException("{$this->name} media was not found or has been deleted (HTTP 404).");
                }
                if ($page['status'] === 429) {
                    throw new \RuntimeException("{$this->name} rate limit reached (HTTP 429). Please try again later.");
                }
                if ($page['status'] >= 200 && $page['status'] < 300) {
                    $og = $this->extractOpenGraph($page['body']);
                }
            } catch (\RuntimeException $re) {
                if (str_contains($re->getMessage(), 'HTTP 404') || str_contains($re->getMessage(), 'HTTP 429')) {
                    throw $re;
                }
            } catch (\Throwable) {
                // Ignore blocked or non-HTML responses
            }
        }

        $title = $oembed['title'] ?? $og['og:title'] ?? $og['twitter:title'] ?? "{$this->name} Media";
        $creator = $oembed['author_name'] ?? $og['og:site_name'] ?? null;
        $thumb = $oembed['thumbnail_url'] ?? $og['og:image'] ?? $og['twitter:image'] ?? null;
        $mediaId = $this->extractMediaId($normalized);
        $duration = null;

        // Build official embed URL for supported platforms
        $embedUrl = null;
        if ($this->slug === 'youtube' && $mediaId) {
            $embedUrl = "https://www.youtube.com/embed/{$mediaId}?rel=0&modestbranding=1";
            if (!$thumb) {
                $thumb = "https://i.ytimg.com/vi/{$mediaId}/hqdefault.jpg";
            }
            // Attempt to read public duration metadata (lengthSeconds) if exposed
            try {
                $watchPage = $this->httpClient->get($normalized, ['Accept' => 'text/html'], 8, 1_572_864);
                if ($watchPage['status'] === 200 && preg_match('/"lengthSeconds":"(\d+)"/', $watchPage['body'], $dm)) {
                    $duration = (int) $dm[1];
                }
            } catch (\Throwable) {
                // Duration remains optional if watch page is unavailable
            }
        } elseif ($this->slug === 'soundcloud' && !empty($oembed['html'])) {
            if (preg_match('/src="([^"]+)"/i', (string) $oembed['html'], $sm)) {
                $embedUrl = html_entity_decode($sm[1], ENT_QUOTES);
            }
        }

        // Normalize common 16:9 oEmbed dimensions (e.g. 200x113 -> 16:9)
        $width = isset($oembed['width']) ? (int) $oembed['width'] : null;
        $height = isset($oembed['height']) ? (int) $oembed['height'] : null;
        $aspectRatio = MediaMetadataDTO::computeAspectRatio($width, $height);
        if ($width && $height && abs(($width / $height) - (16 / 9)) < 0.05) {
            $aspectRatio = '16:9';
        }

        // If OpenGraph exposes a direct public image/video URL (e.g., Pinterest public pins), verify and offer it
        $formats = ['video_audio' => [], 'video_only' => [], 'audio_only' => [], 'image' => []];
        $eligibility = 'restricted';
        $reason = $this->restrictionNote;
        $mediaType = $this->defaultMediaType;

        if ($this->slug === 'pinterest') {
            $pinVideo = $og['og:video:secure_url'] ?? $og['og:video'] ?? null;
            if ($pinVideo && filter_var($pinVideo, FILTER_VALIDATE_URL) && preg_match('/\.(mp4|webm|mov)(\?.*)?$/i', $pinVideo)) {
                $mediaType = 'video';
                $formats = $this->formatSelection->buildCategorizedFormats('video', [[
                    'id' => 'pinterest_video',
                    'quality_label' => 'Original MP4',
                    'width' => isset($og['og:video:width']) ? (int) $og['og:video:width'] : null,
                    'height' => isset($og['og:video:height']) ? (int) $og['og:video:height'] : null,
                    'fps' => 30,
                    'codec' => 'h264',
                    'audio_codec' => 'aac',
                    'has_video' => true,
                    'has_audio' => true,
                    'format' => 'mp4',
                    'file_size' => null,
                    'url' => $pinVideo,
                    'is_original' => true,
                ]]);
                $eligibility = 'supported';
                $reason = null;
            } elseif (!empty($og['og:image']) && filter_var($og['og:image'], FILTER_VALIDATE_URL)) {
                $imgUrl = $og['og:image'];
                $mediaType = 'image';
                $formats = $this->formatSelection->buildCategorizedFormats('image', [], [], [
                    'format' => pathinfo((string) parse_url($imgUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg',
                    'url' => $imgUrl,
                ]);
                $eligibility = 'supported';
                $reason = null;
            }
        }

        return new MediaMetadataDTO(
            platform: $this->slug,
            platformName: $this->name,
            mediaId: $mediaId,
            mediaType: $mediaType,
            title: (string) $title,
            creator: $creator ? (string) $creator : null,
            thumbnailUrl: $thumb ? (string) $thumb : null,
            duration: $duration,
            width: $width,
            height: $height,
            aspectRatio: $aspectRatio,
            eligibility: $eligibility,
            eligibilityReason: $reason,
            formats: $formats,
            metadata: [
                'oembed_available' => $oembed !== null,
                'embed_url' => $embedUrl,
            ],
            normalizedUrl: $normalized,
        );
    }
}
