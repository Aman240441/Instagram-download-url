<?php

namespace App\Services\Platform;

use App\Services\Media\FfmpegService;
use App\Services\Media\FormatSelectionService;
use RuntimeException;

class DirectMediaAdapter extends AbstractPlatformAdapter
{
    private const VIDEO_EXTS = ['mp4', 'webm', 'mkv', 'mov', 'm4v'];
    private const AUDIO_EXTS = ['mp3', 'm4a', 'aac', 'wav', 'flac', 'ogg', 'opus'];
    private const IMAGE_EXTS = ['jpg', 'jpeg', 'png', 'webp', 'avif', 'gif'];

    private string $detectedType = 'direct_video';

    public function getSlug(): string
    {
        return $this->detectedType;
    }

    public function getName(): string
    {
        return match ($this->detectedType) {
            'direct_audio' => 'Direct Audio URL',
            'direct_image' => 'Direct Image URL',
            default => 'Direct Video URL',
        };
    }

    public function getDefaultIntegrationStatus(): string
    {
        return 'supported';
    }

    public function matches(string $url): bool
    {
        $path = strtolower((string) parse_url($url, PHP_URL_PATH));
        $ext = pathinfo($path, PATHINFO_EXTENSION);

        if (in_array($ext, self::VIDEO_EXTS, true)) {
            $this->detectedType = 'direct_video';
            return true;
        }
        if (in_array($ext, self::AUDIO_EXTS, true)) {
            $this->detectedType = 'direct_audio';
            return true;
        }
        if (in_array($ext, self::IMAGE_EXTS, true)) {
            $this->detectedType = 'direct_image';
            return true;
        }

        return false;
    }

    public function extractMediaId(string $url): ?string
    {
        return substr(hash('sha256', $url), 0, 16);
    }

    public function analyze(string $url): MediaMetadataDTO
    {
        $normalized = $this->normalizeUrl($url);
        $headers = $this->httpClient->inspectHeaders($normalized);
        $finalUrl = $headers['final_url'];
        $contentType = $headers['content_type'] ?? '';
        $contentLength = $headers['content_length'];

        if ($headers['status'] >= 400) {
            throw new RuntimeException("Remote server returned HTTP {$headers['status']}.");
        }

        $maxBytes = ((int) config('mediagrab.max_file_size_mb', 500)) * 1024 * 1024;
        if ($contentLength !== null && $contentLength > $maxBytes) {
            throw new RuntimeException('Media file exceeds the maximum allowed size limit.');
        }

        $path = (string) parse_url($finalUrl, PHP_URL_PATH);
        $filename = basename($path) ?: 'media';
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Image handling
        if (str_starts_with($contentType, 'image/') || in_array($ext, self::IMAGE_EXTS, true)) {
            $this->detectedType = 'direct_image';
            $width = null;
            $height = null;
            $format = $ext ?: str_replace('image/', '', $contentType);
            if ($format === 'jpeg') {
                $format = 'jpg';
            }

            try {
                $resp = $this->httpClient->get($finalUrl, [], 15, 15_728_640);
                $info = @getimagesizefromstring($resp['body']);
                if (is_array($info)) {
                    $width = $info[0] ?? null;
                    $height = $info[1] ?? null;
                }
                if (!$contentLength) {
                    $contentLength = strlen($resp['body']);
                }
            } catch (\Throwable) {
                // Keep header-derived info
            }

            $formats = $this->formatSelection->buildCategorizedFormats('image', [], [], [
                'format' => $format ?: 'jpg',
                'width' => $width,
                'height' => $height,
                'file_size' => $contentLength,
                'url' => $finalUrl,
            ]);

            return new MediaMetadataDTO(
                platform: 'direct_image',
                platformName: 'Direct Image URL',
                mediaId: $this->extractMediaId($finalUrl),
                mediaType: 'image',
                title: $filename,
                creator: parse_url($finalUrl, PHP_URL_HOST) ?: null,
                thumbnailUrl: $finalUrl,
                duration: null,
                width: $width,
                height: $height,
                aspectRatio: MediaMetadataDTO::computeAspectRatio($width, $height),
                eligibility: 'supported',
                formats: $formats,
                metadata: ['content_type' => $contentType, 'direct_url' => $finalUrl],
                normalizedUrl: $finalUrl,
            );
        }

        // Video or Audio via FFprobe (with graceful HTTP-header fallback when FFprobe is unavailable)
        $probe = ['video' => null, 'audio' => null, 'duration' => null, 'size' => null];
        try {
            $probe = $this->ffmpeg->probe($finalUrl, true);
        } catch (\Throwable) {
            // Fall back to verified HTTP Content-Type / extension when FFprobe is unavailable or blocked
        }

        $video = $probe['video'];
        $audio = $probe['audio'];
        $duration = $probe['duration'] ? (int) round($probe['duration']) : null;
        $size = $probe['size'] ?? $contentLength;

        $isAudioFallback = $video === null && $audio === null && (str_starts_with($contentType, 'audio/') || in_array($ext, self::AUDIO_EXTS, true));
        $isVideoFallback = $video === null && $audio === null && (str_starts_with($contentType, 'video/') || in_array($ext, self::VIDEO_EXTS, true));

        if (($video === null && $audio !== null) || $isAudioFallback) {
            $this->detectedType = 'direct_audio';
            $bitrate = isset($audio['bit_rate']) ? (int) round(((int) $audio['bit_rate']) / 1000) : null;
            $codec = $audio['codec_name'] ?? ($ext ?: 'mp3');

            $rawAudio = [[
                'id' => 'direct_audio',
                'codec' => $codec,
                'audio_bitrate' => $bitrate,
                'audio_size' => $size,
                'url' => $finalUrl,
            ]];

            $formats = $this->formatSelection->buildCategorizedFormats('audio', [], $rawAudio);

            return new MediaMetadataDTO(
                platform: 'direct_audio',
                platformName: 'Direct Audio URL',
                mediaId: $this->extractMediaId($finalUrl),
                mediaType: 'audio',
                title: $filename,
                creator: parse_url($finalUrl, PHP_URL_HOST) ?: null,
                thumbnailUrl: null,
                duration: $duration,
                width: null,
                height: null,
                aspectRatio: null,
                eligibility: 'supported',
                formats: $formats,
                audioStreams: $rawAudio,
                metadata: ['content_type' => $contentType, 'direct_url' => $finalUrl, 'codec' => $codec, 'bitrate_kbps' => $bitrate],
                normalizedUrl: $finalUrl,
            );
        }

        if ($video === null && !$isVideoFallback) {
            throw new RuntimeException('No valid video, audio, or image stream found at the URL.');
        }

        $this->detectedType = 'direct_video';
        $width = isset($video['width']) ? (int) $video['width'] : null;
        $height = isset($video['height']) ? (int) $video['height'] : null;
        $fps = FfmpegService::formatFps($video['avg_frame_rate'] ?? $video['r_frame_rate'] ?? null);
        $vCodec = $video['codec_name'] ?? 'h264';
        $aCodec = $audio['codec_name'] ?? ($isVideoFallback ? 'aac' : null);
        $aBitrate = isset($audio['bit_rate']) ? (int) round(((int) $audio['bit_rate']) / 1000) : null;
        $container = in_array($ext, FormatSelectionService::VIDEO_CONTAINERS, true) ? $ext : 'mp4';

        $rawVideo = [[
            'id' => 'direct_original',
            'quality_label' => FormatSelectionService::resolutionLabel($height),
            'width' => $width,
            'height' => $height,
            'fps' => $fps,
            'codec' => $vCodec,
            'audio_codec' => $aCodec,
            'audio_bitrate' => $aBitrate,
            'has_video' => true,
            'has_audio' => $audio !== null || $isVideoFallback,
            'format' => $container,
            'file_size' => $size,
            'url' => $finalUrl,
            'is_original' => true,
        ]];

        // Offer container remux options for direct video
        foreach (['mp4', 'webm', 'mkv', 'mov'] as $altExt) {
            if ($altExt === $container) {
                continue;
            }
            $rawVideo[] = [
                'id' => "direct_{$altExt}",
                'quality_label' => FormatSelectionService::resolutionLabel($height) . ' (' . strtoupper($altExt) . ')',
                'width' => $width,
                'height' => $height,
                'fps' => $fps,
                'codec' => $vCodec,
                'audio_codec' => $aCodec,
                'audio_bitrate' => $aBitrate,
                'has_video' => true,
                'has_audio' => $audio !== null,
                'format' => $altExt,
                'file_size' => null,
                'url' => $finalUrl,
                'convert_container' => $altExt,
            ];
        }

        $formats = $this->formatSelection->buildCategorizedFormats('video', $rawVideo);

        return new MediaMetadataDTO(
            platform: 'direct_video',
            platformName: 'Direct Video URL',
            mediaId: $this->extractMediaId($finalUrl),
            mediaType: 'video',
            title: $filename,
            creator: parse_url($finalUrl, PHP_URL_HOST) ?: null,
            thumbnailUrl: null,
            duration: $duration,
            width: $width,
            height: $height,
            aspectRatio: MediaMetadataDTO::computeAspectRatio($width, $height),
            eligibility: 'supported',
            formats: $formats,
            metadata: ['content_type' => $contentType, 'direct_url' => $finalUrl],
            normalizedUrl: $finalUrl,
        );
    }
}
