<?php

namespace App\Services\Platform;

use App\Services\Media\FfmpegService;
use App\Services\Media\FormatSelectionService;
use App\Services\Security\SafeHttpClient;
use App\Services\Security\UrlSecurityService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

abstract class AbstractPlatformAdapter implements PlatformAdapterInterface
{
    public function __construct(
        protected readonly UrlSecurityService $urlSecurity,
        protected readonly SafeHttpClient $httpClient,
        protected readonly FfmpegService $ffmpeg,
        protected readonly FormatSelectionService $formatSelection,
    ) {}

    public function normalizeUrl(string $url): string
    {
        return $this->urlSecurity->normalizeUrl($url);
    }

    /**
     * Fetch oEmbed JSON safely if the platform provides an official public oEmbed endpoint.
     */
    protected function fetchOembed(string $oembedEndpoint, string $targetUrl): ?array
    {
        try {
            $resp = $this->httpClient->get($oembedEndpoint . '?url=' . urlencode($targetUrl) . '&format=json', [
                'Accept' => 'application/json',
            ], 10);

            if ($resp['status'] >= 200 && $resp['status'] < 300) {
                $data = json_decode($resp['body'], true);
                return is_array($data) ? $data : null;
            }
            Log::warning('oEmbed endpoint returned non-2xx status', ['endpoint' => $oembedEndpoint, 'status' => $resp['status']]);
        } catch (\Throwable $e) {
            Log::warning('oEmbed fetch failed', ['endpoint' => $oembedEndpoint, 'error' => $e->getMessage()]);
            return null;
        }
        return null;
    }

    /**
     * Extract OpenGraph / Twitter Card meta tags from public HTML when permitted.
     */
    protected function extractOpenGraph(string $html): array
    {
        $og = [];
        if (preg_match_all('/<meta\s+(?:property|name)=["\']([^"\']+)["\']\s+content=["\']([^"\']*)["\']/i', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $og[strtolower($m[1])] = html_entity_decode($m[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            }
        }
        if (preg_match_all('/<meta\s+content=["\']([^"\']*)["\']\s+(?:property|name)=["\']([^"\']+)["\']/i', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $m) {
                $key = strtolower($m[2]);
                if (!isset($og[$key])) {
                    $og[$key] = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                }
            }
        }
        return $og;
    }

    /**
     * Optional authorized yt-dlp JSON inspection when configured by the server administrator.
     */
    protected function tryYtdlpMetadata(string $url): ?array
    {
        $ytdlp = config('mediagrab.ytdlp_path');
        if (!$ytdlp || !is_string($ytdlp)) {
            return null;
        }

        try {
            $process = new Process([
                $ytdlp,
                '--dump-single-json',
                '--no-playlist',
                '--no-warnings',
                '--skip-download',
                $url,
            ]);
            $process->setTimeout(25);
            $process->run();

            if (!$process->isSuccessful()) {
                Log::warning('Extractor metadata command failed', [
                    'platform' => $this->getSlug(),
                    'exit_code' => $process->getExitCode(),
                    'error' => substr(trim($process->getErrorOutput()), -300),
                ]);
                return null;
            }

            $json = json_decode($process->getOutput(), true);
            return is_array($json) ? $json : null;
        } catch (\Throwable $e) {
            Log::warning('Extractor metadata exception', ['platform' => $this->getSlug(), 'error' => $e->getMessage()]);
            return null;
        }
    }

    /**
     * Convert yt-dlp JSON info into standardized MediaMetadataDTO.
     */
    protected function buildDtoFromYtdlp(array $info, string $normalizedUrl): MediaMetadataDTO
    {
        $rawVideoMap = [];
        $rawAudio = [];

        foreach ($info['formats'] ?? [] as $f) {
            if (empty($f['url'])) {
                continue;
            }
            $protocol = strtolower((string) ($f['protocol'] ?? 'https'));
            $ext = strtolower((string) ($f['ext'] ?? 'mp4'));
            if ($ext === 'mhtml' || str_contains($protocol, 'mhtml') || !str_starts_with((string) $f['url'], 'http')) {
                continue;
            }

            $vcodec = $f['vcodec'] ?? 'none';
            $acodec = $f['acodec'] ?? 'none';
            $hasVideo = $vcodec !== 'none';
            $hasAudio = $acodec !== 'none';
            $isHls = str_contains($protocol, 'm3u8');
            $headers = array_intersect_key($f['http_headers'] ?? [], array_flip(['User-Agent', 'Referer']));

            if ($hasVideo) {
                $height = isset($f['height']) ? (int) $f['height'] : null;
                $width = isset($f['width']) ? (int) $f['width'] : null;
                $fps = isset($f['fps']) ? round((float) $f['fps'], 2) : null;
                if (!in_array($ext, ['mp4', 'webm', 'mkv', 'mov'], true)) {
                    $ext = 'mp4';
                }
                $size = $f['filesize'] ?? $f['filesize_approx'] ?? null;

                $entry = [
                    'id' => (string) ($f['format_id'] ?? uniqid('v_')),
                    'quality_label' => FormatSelectionService::resolutionLabel($height),
                    'width' => $width,
                    'height' => $height,
                    'fps' => $fps,
                    'codec' => $vcodec,
                    'audio_codec' => $hasAudio ? $acodec : null,
                    'has_video' => true,
                    'has_audio' => $hasAudio,
                    'format' => $ext,
                    'file_size' => $size,
                    'is_hls' => $isHls,
                    'http_headers' => $headers,
                    'tbr' => $f['tbr'] ?? 0,
                    'url' => $f['url'],
                ];

                // Deduplicate (height, fps, format, has_audio), preferring non-HLS and known file_size
                $dedupKey = ($height ?? 0) . '_' . ($fps ?? 0) . '_' . $ext . '_' . ($hasAudio ? '1' : '0');
                if (!isset($rawVideoMap[$dedupKey])) {
                    $rawVideoMap[$dedupKey] = $entry;
                } else {
                    $existing = $rawVideoMap[$dedupKey];
                    $preferNew = ($existing['is_hls'] && !$isHls)
                        || ($existing['is_hls'] === $isHls && $existing['file_size'] === null && $size !== null)
                        || ($existing['is_hls'] === $isHls && ($entry['tbr'] > $existing['tbr']) && ($size !== null || $existing['file_size'] === null));
                    if ($preferNew) {
                        $rawVideoMap[$dedupKey] = $entry;
                    }
                }
            } elseif ($hasAudio) {
                $abr = $f['abr'] ?? $f['tbr'] ?? null;
                $rawAudio[] = [
                    'id' => (string) ($f['format_id'] ?? uniqid('a_')),
                    'codec' => $acodec,
                    'audio_bitrate' => $abr ? (int) round((float) $abr) : null,
                    'audio_size' => $f['filesize'] ?? $f['filesize_approx'] ?? null,
                    'is_hls' => $isHls,
                    'http_headers' => $headers,
                    'url' => $f['url'],
                ];
            }
        }

        // Prefer non-HLS audio first, then highest bitrate
        usort($rawAudio, fn ($a, $b) => (($a['is_hls'] ?? false) <=> ($b['is_hls'] ?? false))
            ?: (($b['audio_bitrate'] ?? 0) <=> ($a['audio_bitrate'] ?? 0)));

        $rawVideo = array_values($rawVideoMap);
        $mediaType = (empty($rawVideo) && !empty($rawAudio)) ? 'audio' : 'video';
        $formats = $this->formatSelection->buildCategorizedFormats($mediaType, $rawVideo, $rawAudio);

        $width = isset($info['width']) ? (int) $info['width'] : ($formats['video_audio'][0]['width'] ?? null);
        $height = isset($info['height']) ? (int) $info['height'] : ($formats['video_audio'][0]['height'] ?? null);
        $mediaId = isset($info['id']) ? (string) $info['id'] : $this->extractMediaId($normalizedUrl);

        $embedUrl = match ($this->getSlug()) {
            'youtube' => $mediaId ? "https://www.youtube.com/embed/{$mediaId}?rel=0&modestbranding=1" : null,
            'vimeo' => $mediaId ? "https://player.vimeo.com/video/{$mediaId}" : null,
            'dailymotion' => $mediaId ? "https://www.dailymotion.com/embed/video/{$mediaId}" : null,
            default => null,
        };

        $hasAnyFormat = !empty($formats['video_audio']) || !empty($formats['video_only']) || !empty($formats['audio_only']);

        return new MediaMetadataDTO(
            platform: $this->getSlug(),
            platformName: $this->getName(),
            mediaId: $mediaId,
            mediaType: $mediaType,
            title: (string) ($info['title'] ?? $this->getName() . ' Media'),
            creator: $info['uploader'] ?? $info['channel'] ?? null,
            thumbnailUrl: $info['thumbnail'] ?? null,
            duration: isset($info['duration']) ? (int) round((float) $info['duration']) : null,
            width: $width,
            height: $height,
            aspectRatio: MediaMetadataDTO::computeAspectRatio($width, $height),
            eligibility: $hasAnyFormat ? 'supported' : 'restricted',
            eligibilityReason: $hasAnyFormat ? null : 'No downloadable media streams were exposed for this item.',
            formats: $formats,
            audioStreams: $rawAudio,
            metadata: [
                'extractor' => 'authorized_tool',
                'embed_url' => $embedUrl,
            ],
            normalizedUrl: $normalizedUrl,
        );
    }
}
