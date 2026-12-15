<?php

namespace App\Services\Media;

class FormatSelectionService
{
    public const VIDEO_CONTAINERS = ['mp4', 'webm', 'mkv', 'mov'];
    public const AUDIO_FORMATS = ['mp3', 'm4a', 'aac', 'wav', 'flac', 'ogg', 'opus'];
    public const IMAGE_FORMATS = ['jpg', 'jpeg', 'png', 'webp', 'avif'];
    public const AUDIO_BITRATES = [320, 256, 192, 160, 128, 96, 64];

    /**
     * Build categorized download options from real probed stream/format data.
     *
     * @param array<int, array> $rawVideoFormats
     * @param array<int, array> $rawAudioStreams
     * @return array{video_audio: array, video_only: array, audio_only: array, image: array}
     */
    public function buildCategorizedFormats(
        string $mediaType,
        array $rawVideoFormats,
        array $rawAudioStreams = [],
        ?array $imageInfo = null
    ): array {
        if ($mediaType === 'image' && $imageInfo !== null) {
            return [
                'video_audio' => [],
                'video_only' => [],
                'audio_only' => [],
                'image' => $this->buildImageFormats($imageInfo),
            ];
        }

        $videoAudio = [];
        $videoOnly = [];
        $audioOnly = [];

        foreach ($rawVideoFormats as $fmt) {
            $hasAudio = (bool) ($fmt['has_audio'] ?? false);
            $hasVideo = (bool) ($fmt['has_video'] ?? true);

            if ($hasVideo && $hasAudio) {
                $videoAudio[] = $fmt;
            } elseif ($hasVideo && !$hasAudio) {
                $videoOnly[] = $fmt;
                // Pair with a container-compatible audio stream so FFmpeg can use -c:a copy (zero re-encoding)
                if (!empty($rawAudioStreams)) {
                    $container = strtolower((string) ($fmt['format'] ?? 'mp4'));
                    $bestAudio = $this->pickCompatibleAudioStream($rawAudioStreams, $container);
                    $videoAudio[] = array_merge($fmt, [
                        'id' => ($fmt['id'] ?? 'v') . '+merged',
                        'has_audio' => true,
                        'requires_merge' => true,
                        'audio_source_url' => $bestAudio['url'] ?? null,
                        'audio_is_hls' => (bool) ($bestAudio['is_hls'] ?? false),
                        'audio_http_headers' => $bestAudio['http_headers'] ?? [],
                        'audio_codec' => $bestAudio['codec'] ?? 'aac',
                        'note' => 'Merged via FFmpeg (Lossless)',
                    ]);
                }
            }
        }

        // Also offer Video-Only extraction from combined streams when no separate video-only exists
        if (empty($videoOnly) && !empty($videoAudio)) {
            foreach ($videoAudio as $va) {
                if (empty($va['requires_merge'])) {
                    $videoOnly[] = array_merge($va, [
                        'id' => ($va['id'] ?? 'va') . '_vo',
                        'has_audio' => false,
                        'strip_audio' => true,
                        'note' => 'Video stream only (no audio)',
                    ]);
                }
            }
        }

        // Sort descending by height then fps
        $sorter = fn (array $a, array $b) => (($b['height'] ?? 0) <=> ($a['height'] ?? 0))
            ?: (($b['fps'] ?? 0) <=> ($a['fps'] ?? 0));

        usort($videoAudio, $sorter);
        usort($videoOnly, $sorter);

        if (!empty($videoAudio)) {
            $videoAudio[0]['is_best'] = true;
        }
        if (!empty($videoOnly)) {
            $videoOnly[0]['is_best'] = true;
        }

        // Build audio-only options from real audio streams or primary video stream's audio
        $audioSource = !empty($rawAudioStreams)
            ? $rawAudioStreams[0]
            : (!empty($videoAudio) ? $videoAudio[0] : null);

        if ($audioSource !== null) {
            $sourceBitrate = isset($audioSource['audio_bitrate']) ? (int) $audioSource['audio_bitrate'] : null;
            $sourceCodec = $audioSource['audio_codec'] ?? $audioSource['codec'] ?? 'unknown';

            $audioOnly[] = [
                'id' => 'audio_original',
                'quality_label' => 'Original Audio',
                'format' => $this->mapCodecToExt($sourceCodec),
                'source_bitrate_kbps' => $sourceBitrate,
                'target_bitrate_kbps' => null,
                'codec' => $sourceCodec,
                'file_size' => $audioSource['audio_size'] ?? null,
                'url' => $audioSource['url'] ?? null,
                'is_hls' => (bool) ($audioSource['is_hls'] ?? false),
                'http_headers' => $audioSource['http_headers'] ?? [],
                'is_original' => true,
                'is_best' => true,
            ];

            foreach (['mp3', 'm4a', 'aac', 'wav', 'flac', 'ogg', 'opus'] as $targetExt) {
                $isLossless = in_array($targetExt, ['wav', 'flac'], true);
                $defaultBitrate = $isLossless ? null : ($sourceBitrate ? min($sourceBitrate, 192) : 192);
                $audioOnly[] = [
                    'id' => "audio_{$targetExt}",
                    'quality_label' => $isLossless ? strtoupper($targetExt) . ' (Lossless Container)' : strtoupper($targetExt) . ($defaultBitrate ? " ({$defaultBitrate} kbps)" : ''),
                    'format' => $targetExt,
                    'source_bitrate_kbps' => $sourceBitrate,
                    'target_bitrate_kbps' => $defaultBitrate,
                    'codec' => $targetExt,
                    'file_size' => null,
                    'url' => $audioSource['url'] ?? null,
                    'is_hls' => (bool) ($audioSource['is_hls'] ?? false),
                    'http_headers' => $audioSource['http_headers'] ?? [],
                    'is_original' => false,
                    'available_bitrates' => $isLossless ? [] : $this->compatibleBitrates($sourceBitrate),
                ];
            }
        }

        return [
            'video_audio' => $videoAudio,
            'video_only' => $videoOnly,
            'audio_only' => $audioOnly,
            'image' => [],
        ];
    }

    public function buildImageFormats(array $imageInfo): array
    {
        $origExt = strtolower($imageInfo['format'] ?? 'jpg');
        $width = $imageInfo['width'] ?? null;
        $height = $imageInfo['height'] ?? null;
        $size = $imageInfo['file_size'] ?? null;
        $url = $imageInfo['url'] ?? null;

        $formats = [
            [
                'id' => 'img_original',
                'quality_label' => 'Original Quality',
                'format' => $origExt,
                'width' => $width,
                'height' => $height,
                'file_size' => $size,
                'url' => $url,
                'is_original' => true,
                'is_best' => true,
            ],
        ];

        foreach (self::IMAGE_FORMATS as $ext) {
            if ($ext === $origExt) {
                continue;
            }
            $formats[] = [
                'id' => "img_{$ext}",
                'quality_label' => 'Convert to ' . strtoupper($ext),
                'format' => $ext,
                'width' => $width,
                'height' => $height,
                'file_size' => null,
                'url' => $url,
                'is_original' => false,
            ];
        }

        return $formats;
    }

    public static function resolutionLabel(?int $height): string
    {
        if (!$height) {
            return 'Original';
        }
        return match (true) {
            $height >= 4320 => '4320p (8K)',
            $height >= 2160 => '2160p (4K)',
            $height >= 1440 => '1440p (2K)',
            $height >= 1080 => '1080p (Full HD)',
            $height >= 720 => '720p (HD)',
            $height >= 480 => '480p (SD)',
            $height >= 360 => '360p',
            $height >= 240 => '240p',
            default => "{$height}p",
        };
    }

    private function pickCompatibleAudioStream(array $audioStreams, string $container): array
    {
        $preferred = match ($container) {
            'mp4', 'mov' => ['aac', 'mp4a', 'mp3'],
            'webm' => ['opus', 'vorbis'],
            default => ['aac', 'mp4a', 'opus', 'mp3'],
        };

        foreach ($audioStreams as $stream) {
            $codec = strtolower((string) ($stream['codec'] ?? ''));
            foreach ($preferred as $p) {
                if (str_contains($codec, $p)) {
                    return $stream;
                }
            }
        }

        return $audioStreams[0];
    }

    private function compatibleBitrates(?int $sourceBitrate): array
    {
        if (!$sourceBitrate) {
            return self::AUDIO_BITRATES;
        }
        // Only offer bitrates <= source or standard <=192 when source is unknown, never claim upscaling improves quality
        return array_values(array_filter(self::AUDIO_BITRATES, fn (int $b) => $b <= max($sourceBitrate, 128)));
    }

    private function mapCodecToExt(string $codec): string
    {
        return match (strtolower($codec)) {
            'aac' => 'm4a',
            'mp3' => 'mp3',
            'opus' => 'opus',
            'vorbis' => 'ogg',
            'flac' => 'flac',
            default => str_starts_with(strtolower($codec), 'pcm_') ? 'wav' : 'm4a',
        };
    }
}
