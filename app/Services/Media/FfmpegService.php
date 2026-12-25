<?php

namespace App\Services\Media;

use RuntimeException;
use Symfony\Component\Process\Process;

class FfmpegService
{
    private string $ffmpegPath;
    private string $ffprobePath;

    public function __construct()
    {
        $this->ffmpegPath = (string) config('mediagrab.ffmpeg_path', 'ffmpeg');
        $this->ffprobePath = (string) config('mediagrab.ffprobe_path', 'ffprobe');
    }

    public function isAvailable(): bool
    {
        try {
            $process = new Process([$this->ffmpegPath, '-version']);
            $process->setTimeout(5);
            $process->run();
            return $process->isSuccessful();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Probe a local file or safe remote HTTP/HTTPS URL using FFprobe.
     *
     * @return array{format: array, streams: array, video: array|null, audio: array|null, duration: float|null, size: int|null}
     */
    public function probe(string $target, bool $isRemote = false): array
    {
        $args = [
            $this->ffprobePath,
            '-v', 'quiet',
            '-print_format', 'json',
            '-show_format',
            '-show_streams',
        ];

        if ($isRemote) {
            $args[] = '-analyzeduration';
            $args[] = '2000000';
            $args[] = '-probesize';
            $args[] = '1048576';
            $args[] = '-protocol_whitelist';
            $args[] = 'http,https,tls,tcp';
            $args[] = '-timeout';
            $args[] = '5000000'; // 5s in microseconds
        }

        $args[] = $target;

        $process = new Process($args);
        $process->setTimeout($isRemote ? 8 : 20);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException('Unable to inspect media metadata with FFprobe.');
        }

        $data = json_decode($process->getOutput(), true);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid FFprobe metadata output.');
        }

        $streams = $data['streams'] ?? [];
        $format = $data['format'] ?? [];
        $videoStream = null;
        $audioStream = null;

        foreach ($streams as $stream) {
            $type = $stream['codec_type'] ?? '';
            if ($type === 'video' && $videoStream === null && (($stream['disposition']['attached_pic'] ?? 0) === 0)) {
                $videoStream = $stream;
            } elseif ($type === 'audio' && $audioStream === null) {
                $audioStream = $stream;
            }
        }

        $duration = isset($format['duration']) ? (float) $format['duration'] : null;
        $size = isset($format['size']) ? (int) $format['size'] : null;

        return [
            'format' => $format,
            'streams' => $streams,
            'video' => $videoStream,
            'audio' => $audioStream,
            'duration' => $duration,
            'size' => $size,
        ];
    }

    /**
     * Merge separate video and audio files, preferring lossless stream copy when compatible.
     */
    public function mergeVideoAudio(
        string $videoPath,
        string $audioPath,
        string $outputPath,
        string $container = 'mp4',
        ?float $durationSeconds = null,
        ?callable $onProgress = null,
        ?callable $shouldCancel = null,
        ?string $knownVCodec = null,
        ?string $knownACodec = null
    ): void {
        $vCodec = $knownVCodec ? strtolower($knownVCodec) : strtolower($this->probe($videoPath)['video']['codec_name'] ?? '');
        $aCodec = $knownACodec ? strtolower($knownACodec) : strtolower($this->probe($audioPath)['audio']['codec_name'] ?? '');

        $canCopyVideo = match ($container) {
            'mp4', 'mov' => in_array($vCodec, ['h264', 'avc1', 'hevc', 'h265', 'av1', 'av01', 'mpeg4'], true) || str_starts_with($vCodec, 'avc1'),
            'webm' => in_array($vCodec, ['vp8', 'vp9', 'av1', 'av01'], true),
            'mkv' => true,
            default => false,
        };

        $canCopyAudio = match ($container) {
            'mp4', 'mov' => in_array($aCodec, ['aac', 'mp4a', 'mp3', 'alac', 'ac3', 'eac3'], true) || str_starts_with($aCodec, 'mp4a'),
            'webm' => in_array($aCodec, ['opus', 'vorbis'], true),
            'mkv' => true,
            default => false,
        };

        $args = [
            $this->ffmpegPath,
            '-y',
            '-i', $videoPath,
            '-i', $audioPath,
            '-map', '0:v:0',
            '-map', '1:a:0',
            '-c:v', $canCopyVideo ? 'copy' : ($container === 'webm' ? 'libvpx-vp9' : 'libx264'),
            '-c:a', $canCopyAudio ? 'copy' : ($container === 'webm' ? 'libopus' : 'aac'),
        ];

        if ($container === 'mp4') {
            $args[] = '-movflags';
            $args[] = '+faststart';
        }

        $args[] = '-shortest';
        $args[] = '-progress';
        $args[] = 'pipe:1';
        $args[] = $outputPath;

        $this->runFfmpeg($args, $durationSeconds, $onProgress, $shouldCancel);
    }

    /**
     * Extract or convert audio stream.
     */
    public function convertAudio(
        string $inputPath,
        string $outputPath,
        string $format,
        ?int $bitrateKbps = null,
        ?float $durationSeconds = null,
        ?callable $onProgress = null,
        ?callable $shouldCancel = null
    ): void {
        $format = strtolower($format);
        $probe = $this->probe($inputPath);
        $srcCodec = strtolower($probe['audio']['codec_name'] ?? '');

        $args = [
            $this->ffmpegPath,
            '-y',
            '-i', $inputPath,
            '-vn',
        ];

        // Lossless copy when format matches source codec and no re-encode bitrate requested
        $canCopy = $bitrateKbps === null && match ($format) {
            'mp3' => $srcCodec === 'mp3',
            'm4a', 'aac' => $srcCodec === 'aac',
            'opus' => $srcCodec === 'opus',
            'ogg' => $srcCodec === 'vorbis',
            'flac' => $srcCodec === 'flac',
            'wav' => str_starts_with($srcCodec, 'pcm_'),
            default => false,
        };

        if ($canCopy) {
            $args[] = '-c:a';
            $args[] = 'copy';
        } else {
            $codecArgs = match ($format) {
                'mp3' => ['-c:a', 'libmp3lame'],
                'm4a', 'aac' => ['-c:a', 'aac'],
                'wav' => ['-c:a', 'pcm_s16le'],
                'flac' => ['-c:a', 'flac'],
                'ogg' => ['-c:a', 'libvorbis'],
                'opus' => ['-c:a', 'libopus'],
                default => throw new RuntimeException("Unsupported audio format: {$format}"),
            };
            array_push($args, ...$codecArgs);

            if ($bitrateKbps !== null && !in_array($format, ['wav', 'flac'], true)) {
                $args[] = '-b:a';
                $args[] = "{$bitrateKbps}k";
            }
        }

        $args[] = '-progress';
        $args[] = 'pipe:1';
        $args[] = $outputPath;

        $this->runFfmpeg($args, $durationSeconds, $onProgress, $shouldCancel);
    }

    /**
     * Convert or remux video container.
     */
    public function convertVideo(
        string $inputPath,
        string $outputPath,
        string $targetFormat,
        bool $videoOnly = false,
        ?string $crf = null,
        ?int $maxHeight = null,
        ?float $durationSeconds = null,
        ?callable $onProgress = null,
        ?callable $shouldCancel = null
    ): void {
        $targetFormat = strtolower($targetFormat);
        $probe = $this->probe($inputPath);
        $vCodec = strtolower($probe['video']['codec_name'] ?? '');
        $aCodec = strtolower($probe['audio']['codec_name'] ?? '');

        $needsVideoReencode = $crf !== null || $maxHeight !== null || match ($targetFormat) {
            'mp4', 'mov' => !in_array($vCodec, ['h264', 'hevc', 'av1'], true),
            'webm' => !in_array($vCodec, ['vp8', 'vp9', 'av1'], true),
            'mkv' => false,
            default => true,
        };

        $args = [
            $this->ffmpegPath,
            '-y',
            '-i', $inputPath,
        ];

        if ($maxHeight !== null) {
            // Never upscale: scale down only if source height exceeds target
            $args[] = '-vf';
            $args[] = "scale=-2:'min(ih,{$maxHeight})'";
        }

        if ($needsVideoReencode) {
            if ($targetFormat === 'webm') {
                array_push($args, '-c:v', 'libvpx-vp9', '-crf', $crf ?? '32', '-b:v', '0');
            } else {
                array_push($args, '-c:v', 'libx264', '-preset', 'medium', '-crf', $crf ?? '23');
            }
        } else {
            array_push($args, '-c:v', 'copy');
        }

        if ($videoOnly || $probe['audio'] === null) {
            $args[] = '-an';
        } else {
            $canCopyAudio = match ($targetFormat) {
                'mp4', 'mov' => in_array($aCodec, ['aac', 'mp3'], true),
                'webm' => in_array($aCodec, ['opus', 'vorbis'], true),
                'mkv' => true,
                default => false,
            };
            if ($canCopyAudio) {
                array_push($args, '-c:a', 'copy');
            } else {
                array_push($args, '-c:a', $targetFormat === 'webm' ? 'libopus' : 'aac', '-b:a', '192k');
            }
        }

        if ($targetFormat === 'mp4') {
            array_push($args, '-movflags', '+faststart');
        }

        array_push($args, '-progress', 'pipe:1', $outputPath);

        $this->runFfmpeg($args, $durationSeconds, $onProgress, $shouldCancel);
    }

    /**
     * Convert or compress image (JPG, JPEG, PNG, WEBP, AVIF).
     */
    public function convertImage(string $inputPath, string $outputPath, string $targetFormat, int $quality = 90): void
    {
        $targetFormat = strtolower($targetFormat);
        $quality = max(10, min(100, $quality));

        $args = [$this->ffmpegPath, '-y', '-i', $inputPath];

        match ($targetFormat) {
            'jpg', 'jpeg' => array_push($args, '-q:v', (string) max(2, (int) round((100 - $quality) / 3.5 + 2))),
            'png' => array_push($args, '-compression_level', '6'),
            'webp' => array_push($args, '-c:v', 'libwebp', '-quality', (string) $quality),
            'avif' => array_push($args, '-c:v', 'libaom-av1', '-still-picture', '1', '-crf', (string) max(12, (int) round((100 - $quality) * 0.5))),
            'bmp', 'tiff', 'tif', 'gif' => null,
            default => throw new RuntimeException("Unsupported image format: {$targetFormat}"),
        };

        $args[] = $outputPath;

        $process = new Process($args);
        $process->setTimeout(60);
        $process->run();

        if (!$process->isSuccessful() || !is_file($outputPath) || filesize($outputPath) === 0) {
            throw new RuntimeException('Image conversion failed: ' . trim($process->getErrorOutput()));
        }
    }

    public function remuxHlsStream(
        string $hlsUrl,
        string $outputPath,
        string $targetFormat = 'mp4',
        array $headers = [],
        bool $videoOnly = false,
        ?float $durationSeconds = null,
        ?callable $onProgress = null,
        ?callable $shouldCancel = null
    ): void {
        $args = [
            $this->ffmpegPath,
            '-y',
            '-protocol_whitelist', 'file,http,https,tls,tcp,crypto',
        ];

        if (!empty($headers['User-Agent'])) {
            $args[] = '-user_agent';
            $args[] = str_replace(["\r", "\n"], '', (string) $headers['User-Agent']);
        }
        if (!empty($headers['Referer'])) {
            $args[] = '-headers';
            $args[] = 'Referer: ' . str_replace(["\r", "\n"], '', (string) $headers['Referer']) . "\r\n";
        }

        array_push($args, '-i', $hlsUrl, '-c:v', 'copy');
        if ($videoOnly) {
            $args[] = '-an';
        } else {
            array_push($args, '-c:a', 'copy');
        }
        if (strtolower($targetFormat) === 'mp4') {
            array_push($args, '-bsf:a', 'aac_adtstoasc', '-movflags', '+faststart');
        }
        array_push($args, '-progress', 'pipe:1', $outputPath);

        $this->runFfmpeg($args, $durationSeconds, $onProgress, $shouldCancel);
    }

    public function generateThumbnail(string $inputPath, string $outputPath, float $atSeconds = 1.0): void
    {
        $args = [
            $this->ffmpegPath,
            '-y',
            '-ss', (string) max(0, $atSeconds),
            '-i', $inputPath,
            '-vframes', '1',
            '-q:v', '3',
            $outputPath,
        ];

        $process = new Process($args);
        $process->setTimeout(30);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new RuntimeException('Failed to generate thumbnail.');
        }
    }

    public function verifyIntegrity(string $filePath): bool
    {
        if (!is_file($filePath) || filesize($filePath) === 0) {
            return false;
        }

        if (!$this->isAvailable()) {
            $head = (string) @file_get_contents($filePath, false, null, 0, 256);
            return !preg_match('/^\s*<(?:!DOCTYPE|html)\b/i', $head);
        }

        try {
            $probe = $this->probe($filePath);
            return !empty($probe['streams']);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function formatFps(?string $avgFrameRate): ?float
    {
        if (!$avgFrameRate || !str_contains($avgFrameRate, '/')) {
            return $avgFrameRate ? round((float) $avgFrameRate, 2) : null;
        }
        [$num, $den] = explode('/', $avgFrameRate, 2);
        $denF = (float) $den;
        if ($denF <= 0) {
            return null;
        }
        return round((float) $num / $denF, 2);
    }

    /**
     * Execute FFmpeg and stream real-time progress via callback.
     */
    private function runFfmpeg(
        array $args,
        ?float $durationSeconds = null,
        ?callable $onProgress = null,
        ?callable $shouldCancel = null
    ): void {
        $process = new Process($args);
        $process->setTimeout((int) config('mediagrab.ffmpeg_timeout_seconds', 600));
        $startedAt = microtime(true);

        $process->start();

        $buffer = '';
        while ($process->isRunning()) {
            if ($shouldCancel && $shouldCancel()) {
                $process->stop(3);
                throw new RuntimeException('Processing was cancelled by the user.');
            }

            $out = $process->getIncrementalOutput();
            if ($out !== '') {
                $buffer .= $out;
                if ($durationSeconds && $durationSeconds > 0 && $onProgress) {
                    if (preg_match_all('/out_time_us=(\d+)/', $buffer, $matches)) {
                        $lastUs = (int) end($matches[1]);
                        $elapsedMedia = $lastUs / 1_000_000;
                        $pct = (int) min(99, max(1, round(($elapsedMedia / $durationSeconds) * 100)));
                        $wallElapsed = microtime(true) - $startedAt;
                        $eta = ($pct > 2 && $wallElapsed > 0.5)
                            ? (int) max(1, round(($wallElapsed / ($pct / 100)) - $wallElapsed))
                            : null;
                        $onProgress($pct, $eta);
                    }
                    // Keep buffer bounded
                    if (strlen($buffer) > 4096) {
                        $buffer = substr($buffer, -1024);
                    }
                }
            }

            usleep(150_000); // 150ms
        }

        if (!$process->isSuccessful()) {
            $err = trim($process->getErrorOutput());
            throw new RuntimeException('Media processing failed' . ($err ? ': ' . substr($err, -300) : '.'));
        }
    }
}
