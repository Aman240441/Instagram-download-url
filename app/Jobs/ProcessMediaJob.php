<?php

namespace App\Jobs;

use App\Services\Media\FfmpegService;
use App\Services\Security\SafeHttpClient;
use App\Services\Storage\EphemeralJobStore;
use App\Services\Storage\TempStorageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class ProcessMediaJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 600;
    public int $tries = 1;

    public function __construct(
        public readonly string $jobId,
    ) {}

    public function handle(
        FfmpegService $ffmpeg,
        SafeHttpClient $httpClient,
        TempStorageService $storage,
        EphemeralJobStore $jobStore,
    ): void {
        $job = $jobStore->findJob($this->jobId);
        if (!$job || $jobStore->isCancelled($job)) {
            return;
        }

        $jobId = $job['id'];
        $updateJob = fn (array $attrs) => $jobStore->updateJob($jobId, $attrs);

        $updateJob([
            'status' => EphemeralJobStore::STATUS_VALIDATING,
            'progress' => 5,
            'status_message' => 'Validating media',
            'started_at' => now()->toIso8601String(),
        ]);

        $shouldCancel = function () use ($jobStore, $jobId): bool {
            $fresh = $jobStore->findJob($jobId);
            return !$fresh || $jobStore->isCancelled($fresh);
        };

        try {
            $options = $job['options_json'] ?? [];
            $maxBytes = ((int) config('mediagrab.max_file_size_mb', 500)) * 1024 * 1024;
            $retentionMins = $storage->retentionMinutes();
            $outputFilename = $storage->sanitizeFilename((string) ($options['output_filename'] ?? 'akaria_output.mp4'));
            $outputPath = $storage->makeTempPath($jobId, $outputFilename);
            $jobType = (string) ($job['job_type'] ?? 'download');
            $inputPath = $job['input_path'] ?? null;

            if ($jobType === 'zip_carousel') {
                $this->handleCarouselZip($jobId, $options, $outputPath, $maxBytes, $httpClient, $storage, $updateJob, $shouldCancel);
            } elseif (!empty($inputPath) && is_file($inputPath)) {
                $this->handleLocalConversion($jobType, $options, $inputPath, $outputPath, $job['audio_path'] ?? null, $ffmpeg, $updateJob, $shouldCancel);
            } else {
                $this->handleRemoteMedia($jobId, $jobType, $options, $outputPath, $maxBytes, $ffmpeg, $httpClient, $storage, $updateJob, $shouldCancel);
            }

            if ($shouldCancel()) {
                $storage->deleteJobDir($jobId);
                return;
            }

            $updateJob([
                'status' => EphemeralJobStore::STATUS_FINALIZING,
                'progress' => 96,
                'status_message' => 'Finalizing file',
            ]);

            if (!is_file($outputPath) || filesize($outputPath) === 0) {
                throw new RuntimeException('Output file could not be created.');
            }

            $ext = strtolower(pathinfo($outputPath, PATHINFO_EXTENSION));
            if (in_array($ext, ['mp4', 'webm', 'mkv', 'mov', 'mp3', 'm4a', 'aac', 'wav', 'flac', 'ogg', 'opus'], true)) {
                if (!$ffmpeg->verifyIntegrity($outputPath)) {
                    throw new RuntimeException('Output file failed FFprobe integrity verification.');
                }
            }

            $size = (int) filesize($outputPath);
            $mime = mime_content_type($outputPath) ?: 'application/octet-stream';
            $token = Str::random(48);
            $expiresAt = now()->addMinutes($retentionMins);

            Cache::store('file')->put('mg_dl_token:' . $token, $jobId, $expiresAt);

            $updateJob([
                'status' => EphemeralJobStore::STATUS_READY,
                'progress' => 100,
                'status_message' => 'Download ready',
                'eta_seconds' => 0,
                'output_path' => $outputPath,
                'output_filename' => $outputFilename,
                'output_mime' => $mime,
                'output_size' => $size,
                'download_token' => $token,
                'completed_at' => now()->toIso8601String(),
                'expires_at' => $expiresAt->toIso8601String(),
            ]);
        } catch (Throwable $e) {
            $storage->deleteJobDir($jobId);

            if ($shouldCancel()) {
                $updateJob([
                    'status' => EphemeralJobStore::STATUS_CANCELLED,
                    'status_message' => 'Cancelled',
                    'completed_at' => now()->toIso8601String(),
                ]);
                return;
            }

            $updateJob([
                'status' => EphemeralJobStore::STATUS_FAILED,
                'status_message' => 'Download failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now()->toIso8601String(),
            ]);
        }
    }

    private function handleRemoteMedia(
        string $jobId,
        string $jobType,
        array $options,
        string $outputPath,
        int $maxBytes,
        FfmpegService $ffmpeg,
        SafeHttpClient $httpClient,
        TempStorageService $storage,
        callable $updateJob,
        callable $shouldCancel,
    ): void {
        $sourceUrl = (string) ($options['source_url'] ?? '');
        if ($sourceUrl === '') {
            throw new RuntimeException('No authorized source URL provided for processing.');
        }

        $targetFormat = strtolower((string) ($options['target_format'] ?? pathinfo($outputPath, PATHINFO_EXTENSION)));
        $duration = isset($options['duration']) ? (float) $options['duration'] : null;
        $headers = $options['http_headers'] ?? [];
        $srcExt = strtolower(pathinfo((string) parse_url($sourceUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'tmp');
        $rawSourcePath = $storage->makeTempPath($jobId, 'source_primary.' . $srcExt);

        if (!empty($options['is_hls'])) {
            $updateJob([
                'status' => EphemeralJobStore::STATUS_PROCESSING_VIDEO,
                'progress' => 25,
                'status_message' => 'Remuxing HLS stream',
            ]);
            $ffmpeg->remuxHlsStream(
                $sourceUrl,
                $outputPath,
                $targetFormat ?: 'mp4',
                $headers,
                !empty($options['video_only']),
                $duration,
                fn (int $pct, ?int $eta) => $updateJob([
                    'progress' => 25 + (int) round($pct * 0.68),
                    'eta_seconds' => $eta,
                ]),
                $shouldCancel
            );
            return;
        }

        if ($jobType === 'merge' && !empty($options['audio_source_url'])) {
            $updateJob([
                'status' => EphemeralJobStore::STATUS_RETRIEVING,
                'progress' => 15,
                'status_message' => 'Retrieving video and audio streams in parallel',
            ]);
            $audioRawPath = $storage->makeTempPath($jobId, 'source_audio.m4a');

            $httpClient->downloadManyParallel(
                [
                    ['url' => $sourceUrl, 'path' => $rawSourcePath, 'headers' => $headers],
                    ['url' => (string) $options['audio_source_url'], 'path' => $audioRawPath, 'headers' => $options['audio_http_headers'] ?? $headers],
                ],
                $maxBytes,
                function (int $dlNow, int $dlTotal) use ($updateJob): void {
                    if ($dlTotal > 0) {
                        $pct = 15 + (int) round(($dlNow / $dlTotal) * 55);
                        $updateJob(['progress' => min(70, $pct)]);
                    }
                },
                $shouldCancel
            );

            $updateJob([
                'status' => EphemeralJobStore::STATUS_MERGING,
                'progress' => 75,
                'status_message' => 'Merging audio and video',
            ]);
            $ffmpeg->mergeVideoAudio(
                $rawSourcePath,
                $audioRawPath,
                $outputPath,
                $targetFormat ?: 'mp4',
                $duration,
                fn (int $pct, ?int $eta) => $updateJob([
                    'progress' => 75 + (int) round($pct * 0.20),
                    'eta_seconds' => $eta,
                ]),
                $shouldCancel,
                $options['video_codec'] ?? null,
                $options['audio_codec'] ?? null
            );
            return;
        }

        $updateJob([
            'status' => EphemeralJobStore::STATUS_RETRIEVING,
            'progress' => 12,
            'status_message' => 'Retrieving authorized media',
        ]);

        $httpClient->downloadToFile(
            $sourceUrl,
            $rawSourcePath,
            $maxBytes,
            function (int $dlNow, int $dlTotal) use ($updateJob): void {
                if ($dlTotal > 0) {
                    $pct = 12 + (int) round(($dlNow / $dlTotal) * 38);
                    $updateJob(['progress' => min(50, $pct)]);
                }
            },
            $shouldCancel,
            $headers
        );

        if ($jobType === 'extract_audio' || $jobType === 'convert_audio') {
            $updateJob([
                'status' => EphemeralJobStore::STATUS_PROCESSING_AUDIO,
                'progress' => 55,
                'status_message' => 'Processing audio',
            ]);
            $bitrate = isset($options['bitrate_kbps']) ? (int) $options['bitrate_kbps'] : null;
            $ffmpeg->convertAudio(
                $rawSourcePath,
                $outputPath,
                $targetFormat ?: 'mp3',
                $bitrate,
                $duration,
                fn (int $pct, ?int $eta) => $updateJob([
                    'progress' => 55 + (int) round($pct * 0.40),
                    'eta_seconds' => $eta,
                ]),
                $shouldCancel
            );
            return;
        }

        if ($jobType === 'convert_image') {
            $updateJob([
                'status' => EphemeralJobStore::STATUS_CONVERTING,
                'progress' => 65,
                'status_message' => 'Converting image format',
            ]);
            $ffmpeg->convertImage($rawSourcePath, $outputPath, $targetFormat ?: 'png', (int) ($options['quality'] ?? 90));
            return;
        }

        $needsVideoProcess = !empty($options['video_only'])
            || (!empty($options['convert_container']) && $options['convert_container'] !== $srcExt);

        if ($needsVideoProcess) {
            $updateJob([
                'status' => EphemeralJobStore::STATUS_PROCESSING_VIDEO,
                'progress' => 55,
                'status_message' => 'Processing video',
            ]);
            $ffmpeg->convertVideo(
                $rawSourcePath,
                $outputPath,
                $targetFormat ?: 'mp4',
                !empty($options['video_only']),
                null,
                null,
                $duration,
                fn (int $pct, ?int $eta) => $updateJob([
                    'progress' => 55 + (int) round($pct * 0.40),
                    'eta_seconds' => $eta,
                ]),
                $shouldCancel
            );
            return;
        }

        rename($rawSourcePath, $outputPath);
    }

    private function handleLocalConversion(
        string $jobType,
        array $options,
        string $inputPath,
        string $outputPath,
        ?string $audioPath,
        FfmpegService $ffmpeg,
        callable $updateJob,
        callable $shouldCancel,
    ): void {
        $targetFormat = strtolower((string) ($options['target_format'] ?? pathinfo($outputPath, PATHINFO_EXTENSION)));
        $duration = null;

        if (!in_array($jobType, ['convert_image', 'compress_image'], true)) {
            $probe = $ffmpeg->probe($inputPath);
            $duration = $probe['duration'];
        }

        $progressCb = fn (int $pct, ?int $eta) => $updateJob([
            'progress' => 15 + (int) round($pct * 0.80),
            'eta_seconds' => $eta,
        ]);

        match ($jobType) {
            'extract_audio', 'convert_audio', 'compress_audio' => (function () use ($jobType, $updateJob, $ffmpeg, $inputPath, $outputPath, $targetFormat, $options, $duration, $progressCb, $shouldCancel) {
                $updateJob(['status' => EphemeralJobStore::STATUS_PROCESSING_AUDIO, 'progress' => 15, 'status_message' => 'Processing audio']);
                $bitrate = isset($options['bitrate_kbps']) ? (int) $options['bitrate_kbps'] : ($jobType === 'compress_audio' ? 96 : 192);
                $ffmpeg->convertAudio($inputPath, $outputPath, $targetFormat ?: 'mp3', $bitrate, $duration, $progressCb, $shouldCancel);
            })(),
            'convert_image', 'compress_image' => (function () use ($jobType, $updateJob, $ffmpeg, $inputPath, $outputPath, $targetFormat, $options) {
                $updateJob(['status' => EphemeralJobStore::STATUS_CONVERTING, 'progress' => 45, 'status_message' => 'Converting image']);
                $quality = $jobType === 'compress_image' ? (int) ($options['quality'] ?? 70) : (int) ($options['quality'] ?? 92);
                $ffmpeg->convertImage($inputPath, $outputPath, $targetFormat ?: 'webp', $quality);
            })(),
            'compress_video' => (function () use ($updateJob, $ffmpeg, $inputPath, $outputPath, $targetFormat, $options, $duration, $progressCb, $shouldCancel) {
                $updateJob(['status' => EphemeralJobStore::STATUS_PROCESSING_VIDEO, 'progress' => 15, 'status_message' => 'Compressing video']);
                $crf = (string) ($options['crf'] ?? '28');
                $maxHeight = isset($options['max_height']) ? (int) $options['max_height'] : null;
                $ffmpeg->convertVideo($inputPath, $outputPath, $targetFormat ?: 'mp4', false, $crf, $maxHeight, $duration, $progressCb, $shouldCancel);
            })(),
            'remove_audio' => (function () use ($updateJob, $ffmpeg, $inputPath, $outputPath, $targetFormat, $duration, $progressCb, $shouldCancel) {
                $updateJob(['status' => EphemeralJobStore::STATUS_PROCESSING_VIDEO, 'progress' => 15, 'status_message' => 'Removing audio from video']);
                $ffmpeg->convertVideo($inputPath, $outputPath, $targetFormat ?: 'mp4', true, null, null, $duration, $progressCb, $shouldCancel);
            })(),
            'replace_audio' => (function () use ($updateJob, $ffmpeg, $inputPath, $audioPath, $outputPath, $targetFormat, $duration, $progressCb, $shouldCancel) {
                if (!$audioPath || !is_file($audioPath)) {
                    throw new RuntimeException('No audio file provided to add to video.');
                }
                $updateJob(['status' => EphemeralJobStore::STATUS_MERGING, 'progress' => 15, 'status_message' => 'Adding audio to video']);
                $ffmpeg->mergeVideoAudio($inputPath, $audioPath, $outputPath, $targetFormat ?: 'mp4', $duration, $progressCb, $shouldCancel);
            })(),
            default => (function () use ($updateJob, $ffmpeg, $inputPath, $outputPath, $targetFormat, $options, $duration, $progressCb, $shouldCancel) {
                $updateJob(['status' => EphemeralJobStore::STATUS_CONVERTING, 'progress' => 15, 'status_message' => 'Converting format']);
                $ffmpeg->convertVideo($inputPath, $outputPath, $targetFormat ?: 'mp4', !empty($options['video_only']), null, null, $duration, $progressCb, $shouldCancel);
            })(),
        };
    }

    private function handleCarouselZip(
        string $jobId,
        array $options,
        string $outputPath,
        int $maxBytes,
        SafeHttpClient $httpClient,
        TempStorageService $storage,
        callable $updateJob,
        callable $shouldCancel,
    ): void {
        $items = $options['items'] ?? [];
        if (empty($items)) {
            throw new RuntimeException('No carousel items provided for packaging.');
        }

        $zip = new ZipArchive();
        if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create ZIP archive.');
        }

        $total = count($items);
        foreach ($items as $idx => $item) {
            if ($shouldCancel()) {
                $zip->close();
                throw new RuntimeException('Cancelled by user.');
            }
            $itemUrl = $item['url'] ?? '';
            if ($itemUrl === '') {
                continue;
            }
            $ext = strtolower(pathinfo((string) parse_url($itemUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: (($item['type'] ?? 'image') === 'video' ? 'mp4' : 'jpg'));
            $itemPath = $storage->makeTempPath($jobId, sprintf('item_%02d.%s', $idx + 1, $ext));

            $updateJob([
                'status' => EphemeralJobStore::STATUS_RETRIEVING,
                'progress' => 15 + (int) round((($idx + 1) / $total) * 75),
                'status_message' => sprintf('Retrieving item %d of %d', $idx + 1, $total),
            ]);

            $httpClient->downloadToFile($itemUrl, $itemPath, $maxBytes, null, $shouldCancel);
            $zip->addFile($itemPath, sprintf('akaria_%02d.%s', $idx + 1, $ext));
        }

        $zip->close();
    }
}
