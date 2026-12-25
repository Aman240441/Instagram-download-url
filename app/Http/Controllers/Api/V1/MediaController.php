<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Jobs\ProcessMediaJob;
use App\Services\Media\FfmpegService;
use App\Services\Platform\PlatformDetectionService;
use App\Services\Security\UrlSecurityService;
use App\Services\Storage\EphemeralJobStore;
use App\Services\Storage\TempStorageService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MediaController extends Controller
{
    public function __construct(
        private readonly PlatformDetectionService $platformDetection,
        private readonly UrlSecurityService $urlSecurity,
        private readonly TempStorageService $storage,
        private readonly EphemeralJobStore $jobStore,
        private readonly FfmpegService $ffmpeg,
    ) {}

    public function analyze(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'string', 'max:2048'],
        ]);

        try {
            $safeUrl = $this->urlSecurity->validateAndAssertSafe($validated['url']);
            $adapter = $this->platformDetection->resolveAdapter($safeUrl);
            $normalizedUrl = $adapter->normalizeUrl($safeUrl);
            $urlHash = hash('sha256', $normalizedUrl);

            $cachedId = Cache::store('file')->get('mg_analysis_url:' . $urlHash);
            if (is_string($cachedId)) {
                $cached = $this->jobStore->findAnalysis($cachedId);
                if ($cached) {
                    return response()->json(['data' => $this->formatAnalysisResponse($cached)]);
                }
            }

            $dto = $adapter->analyze($normalizedUrl);
            $analysis = $this->jobStore->saveAnalysis([
                'url_hash' => $urlHash,
                'platform' => $dto->platform,
                'media_id' => $dto->mediaId,
                'media_type' => $dto->mediaType,
                'title' => Str::limit($dto->title, 490, ''),
                'creator' => $dto->creator ? Str::limit($dto->creator, 250, '') : null,
                'thumbnail_url' => $dto->thumbnailUrl,
                'duration' => $dto->duration,
                'width' => $dto->width,
                'height' => $dto->height,
                'aspect_ratio' => $dto->aspectRatio,
                'eligibility' => $dto->eligibility,
                'eligibility_reason' => $dto->eligibilityReason,
                'metadata_json' => array_merge($dto->metadata, [
                    'platform_name' => $dto->platformName,
                    'carousel_items' => $dto->carouselItems,
                ]),
                'formats_json' => $dto->formats,
            ], 20);

            Cache::store('file')->put('mg_analysis_url:' . $urlHash, $analysis['id'], now()->addMinutes(20));

            return response()->json(['data' => $this->formatAnalysisResponse($analysis)]);
        } catch (Throwable $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function formats(string $id): JsonResponse
    {
        $analysis = $this->jobStore->findAnalysis($id);
        if (!$analysis) {
            return response()->json(['message' => 'Media analysis not found or expired. Please analyze the URL again.'], 404);
        }

        return response()->json([
            'data' => [
                'id' => $analysis['id'],
                'platform' => $analysis['platform'],
                'media_type' => $analysis['media_type'],
                'eligibility' => $analysis['eligibility'],
                'formats' => $analysis['formats_json'] ?? [],
            ],
        ]);
    }

    public function download(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'analysis_id' => ['required', 'uuid'],
            'category' => ['required', 'in:video_audio,video_only,audio_only,image,carousel_zip,carousel_item'],
            'format_id' => ['nullable', 'string', 'max:80'],
            'target_format' => ['nullable', 'string', 'max:15'],
            'bitrate_kbps' => ['nullable', 'integer', 'min:32', 'max:320'],
            'item_index' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        $analysis = $this->jobStore->findAnalysis($validated['analysis_id']);
        if (!$analysis) {
            return response()->json(['message' => 'Media analysis expired. Please analyze the URL again.'], 404);
        }

        if (($analysis['eligibility'] ?? '') !== 'supported') {
            return response()->json([
                'message' => ($analysis['eligibility_reason'] ?? null) ?: 'This media cannot be downloaded due to platform restrictions.',
            ], 403);
        }

        $category = $validated['category'];
        $formats = $analysis['formats_json'] ?? [];
        $baseTitle = Str::slug(Str::limit($analysis['title'] ?: 'akaria-media', 60, '')) ?: 'akaria-media';

        $jobType = 'download';
        $options = ['duration' => $analysis['duration'] ?? null];

        if ($category === 'carousel_zip') {
            $items = $analysis['metadata_json']['carousel_items'] ?? [];
            if (empty($items)) {
                return response()->json(['message' => 'No carousel items available.'], 422);
            }
            $jobType = 'zip_carousel';
            $options['items'] = $items;
            $options['output_filename'] = "{$baseTitle}_carousel.zip";
        } elseif ($category === 'carousel_item') {
            $items = $analysis['metadata_json']['carousel_items'] ?? [];
            $idx = (int) ($validated['item_index'] ?? 0);
            if (!isset($items[$idx]['url'])) {
                return response()->json(['message' => 'Carousel item not found.'], 404);
            }
            $ext = ($items[$idx]['type'] ?? 'image') === 'video' ? 'mp4' : 'jpg';
            $options['source_url'] = $items[$idx]['url'];
            $options['target_format'] = $ext;
            $options['output_filename'] = sprintf('%s_item_%02d.%s', $baseTitle, $idx + 1, $ext);
        } else {
            $list = $formats[$category] ?? [];
            $selected = null;
            foreach ($list as $item) {
                if (($item['id'] ?? null) === ($validated['format_id'] ?? null)) {
                    $selected = $item;
                    break;
                }
            }
            if (!$selected && !empty($list)) {
                $selected = $list[0];
            }
            if (!$selected || empty($selected['url'])) {
                return response()->json(['message' => 'Requested format is not available for this media.'], 422);
            }

            $targetFormat = strtolower((string) ($validated['target_format'] ?? $selected['format'] ?? 'mp4'));
            $options['source_url'] = $selected['url'];
            $options['target_format'] = $targetFormat;
            $options['is_hls'] = (bool) ($selected['is_hls'] ?? false);
            $options['http_headers'] = $selected['http_headers'] ?? [];

            if ($category === 'video_audio' && !empty($selected['requires_merge']) && !empty($selected['audio_source_url'])) {
                $jobType = 'merge';
                $options['audio_source_url'] = $selected['audio_source_url'];
                $options['audio_http_headers'] = $selected['audio_http_headers'] ?? [];
                $options['video_codec'] = $selected['codec'] ?? null;
                $options['audio_codec'] = $selected['audio_codec'] ?? null;
            } elseif ($category === 'video_only') {
                $options['video_only'] = true;
            } elseif ($category === 'audio_only') {
                $jobType = !empty($selected['is_original']) ? 'extract_audio' : 'convert_audio';
                $options['bitrate_kbps'] = $validated['bitrate_kbps'] ?? $selected['target_bitrate_kbps'] ?? null;
            } elseif ($category === 'image') {
                $jobType = !empty($selected['is_original']) ? 'download' : 'convert_image';
            }

            if (!empty($selected['convert_container'])) {
                $options['convert_container'] = $selected['convert_container'];
            }

            $options['output_filename'] = "{$baseTitle}.{$targetFormat}";
        }

        $job = $this->jobStore->createJob([
            'analysis_id' => $analysis['id'],
            'job_type' => $jobType,
            'platform' => $analysis['platform'],
            'status' => EphemeralJobStore::STATUS_QUEUED,
            'progress' => 0,
            'status_message' => 'Preparing download',
            'options_json' => $options,
        ]);

        ProcessMediaJob::dispatch($job['id']);
        $fresh = $this->jobStore->findJob($job['id']) ?? $job;

        return response()->json([
            'data' => [
                'job_id' => $fresh['id'],
                'status' => $fresh['status'],
                'progress' => $fresh['progress'],
                'status_message' => $fresh['status_message'],
            ],
        ], 202);
    }

    public function convert(Request $request): JsonResponse
    {
        $maxMb = (int) config('mediagrab.max_file_size_mb', 500);
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:' . ($maxMb * 1024)],
            'audio_file' => ['required_if:operation,replace_audio', 'nullable', 'file', 'max:' . ($maxMb * 1024)],
            'operation' => ['required', 'in:convert_video,convert_audio,extract_audio,convert_image,compress_video,compress_audio,compress_image,remove_audio,replace_audio'],
            'target_format' => ['required', 'string', 'max:12'],
            'bitrate_kbps' => ['nullable', 'integer', 'min:32', 'max:320'],
            'crf' => ['nullable', 'integer', 'min:18', 'max:38'],
            'max_height' => ['nullable', 'integer', 'in:2160,1440,1080,720,480,360'],
            'quality' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);

        $file = $request->file('file');
        $allowedMimes = [
            'video/mp4', 'video/webm', 'video/x-matroska', 'video/quicktime', 'video/avi',
            'audio/mpeg', 'audio/mp4', 'audio/aac', 'audio/wav', 'audio/x-wav', 'audio/flac', 'audio/ogg', 'audio/opus', 'audio/webm',
            'image/jpeg', 'image/png', 'image/webp', 'image/avif',
            'image/bmp', 'image/x-ms-bmp', 'image/tiff', 'image/gif', 'image/x-icon', 'image/vnd.microsoft.icon', 'image/heic', 'image/heif', 'image/svg+xml',
        ];

        $realMime = $file->getMimeType() ?: '';
        if (!in_array($realMime, $allowedMimes, true)) {
            return response()->json(['message' => "Unsupported uploaded file MIME type ({$realMime})."], 422);
        }

        $jobId = (string) Str::uuid();
        $origName = $this->storage->sanitizeFilename($file->getClientOriginalName());
        $baseName = pathinfo($origName, PATHINFO_FILENAME) ?: 'converted';
        $targetFormat = strtolower($validated['target_format']);
        $inputPath = $this->storage->makeTempPath($jobId, 'upload_' . $origName);

        $file->move(dirname($inputPath), basename($inputPath));

        $audioPath = null;
        if ($validated['operation'] === 'replace_audio' && $request->hasFile('audio_file')) {
            $audioFile = $request->file('audio_file');
            $audioMime = $audioFile->getMimeType() ?: '';
            $allowedAudioMimes = [
                'audio/mpeg', 'audio/mp4', 'audio/aac', 'audio/wav', 'audio/x-wav',
                'audio/flac', 'audio/ogg', 'audio/opus', 'audio/webm', 'video/mp4', 'video/webm',
            ];
            if (!in_array($audioMime, $allowedAudioMimes, true)) {
                $this->storage->deleteJobDir($jobId);
                return response()->json(['message' => "Unsupported audio file MIME type ({$audioMime})."], 422);
            }
            $origAudioName = $this->storage->sanitizeFilename($audioFile->getClientOriginalName());
            $audioPath = $this->storage->makeTempPath($jobId, 'audio_' . $origAudioName);
            $audioFile->move(dirname($audioPath), basename($audioPath));
        }

        $job = $this->jobStore->createJob([
            'id' => $jobId,
            'job_type' => $validated['operation'],
            'platform' => 'tool_upload',
            'status' => EphemeralJobStore::STATUS_QUEUED,
            'progress' => 0,
            'status_message' => 'Preparing conversion',
            'input_path' => $inputPath,
            'audio_path' => $audioPath,
            'options_json' => [
                'target_format' => $targetFormat,
                'bitrate_kbps' => $validated['bitrate_kbps'] ?? null,
                'crf' => $validated['crf'] ?? null,
                'max_height' => $validated['max_height'] ?? null,
                'quality' => $validated['quality'] ?? null,
                'output_filename' => "{$baseName}.{$targetFormat}",
            ],
        ]);

        ProcessMediaJob::dispatch($job['id']);
        $fresh = $this->jobStore->findJob($job['id']) ?? $job;

        return response()->json([
            'data' => [
                'job_id' => $fresh['id'],
                'status' => $fresh['status'],
                'progress' => $fresh['progress'],
                'status_message' => $fresh['status_message'],
            ],
        ], 202);
    }

    public function inspectUpload(Request $request): JsonResponse
    {
        $maxMb = (int) config('mediagrab.max_file_size_mb', 500);
        $request->validate([
            'file' => ['required', 'file', 'max:' . ($maxMb * 1024)],
        ]);

        $file = $request->file('file');
        $tempId = 'inspect_' . Str::random(12);
        $path = $this->storage->makeTempPath($tempId, $this->storage->sanitizeFilename($file->getClientOriginalName()));
        $file->move(dirname($path), basename($path));

        try {
            $probe = $this->ffmpeg->probe($path);
            return response()->json([
                'data' => [
                    'filename' => $file->getClientOriginalName(),
                    'size_bytes' => filesize($path),
                    'mime_type' => mime_content_type($path),
                    'duration' => $probe['duration'],
                    'format' => $probe['format']['format_name'] ?? null,
                    'bitrate_kbps' => isset($probe['format']['bit_rate']) ? (int) round(((int) $probe['format']['bit_rate']) / 1000) : null,
                    'video' => $probe['video'] ? [
                        'codec' => $probe['video']['codec_name'] ?? null,
                        'width' => $probe['video']['width'] ?? null,
                        'height' => $probe['video']['height'] ?? null,
                        'fps' => FfmpegService::formatFps($probe['video']['avg_frame_rate'] ?? null),
                        'pix_fmt' => $probe['video']['pix_fmt'] ?? null,
                    ] : null,
                    'audio' => $probe['audio'] ? [
                        'codec' => $probe['audio']['codec_name'] ?? null,
                        'sample_rate' => $probe['audio']['sample_rate'] ?? null,
                        'channels' => $probe['audio']['channels'] ?? null,
                        'bitrate_kbps' => isset($probe['audio']['bit_rate']) ? (int) round(((int) $probe['audio']['bit_rate']) / 1000) : null,
                    ] : null,
                ],
            ]);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } finally {
            $this->storage->deleteJobDir($tempId);
        }
    }

    public function jobStatus(string $id): JsonResponse
    {
        $job = $this->jobStore->findJob($id);
        if (!$job) {
            return response()->json(['message' => 'Processing job not found.'], 404);
        }

        return response()->json(['data' => $this->formatJobStatus($job)]);
    }

    public function jobStream(string $id): StreamedResponse
    {
        return response()->stream(function () use ($id) {
            $start = time();
            while (time() - $start < 120) {
                $job = $this->jobStore->findJob($id);
                if (!$job) {
                    echo "event: error\ndata: " . json_encode(['message' => 'Job not found']) . "\n\n";
                    @ob_flush();
                    flush();
                    break;
                }

                echo "data: " . json_encode($this->formatJobStatus($job)) . "\n\n";
                @ob_flush();
                flush();

                if (in_array($job['status'], [EphemeralJobStore::STATUS_READY, EphemeralJobStore::STATUS_FAILED, EphemeralJobStore::STATUS_CANCELLED], true)) {
                    break;
                }

                usleep(750_000);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
        ]);
    }

    public function cancelJob(string $id): JsonResponse
    {
        $job = $this->jobStore->findJob($id);
        if (!$job) {
            return response()->json(['message' => 'Job not found.'], 404);
        }

        if (in_array($job['status'], [EphemeralJobStore::STATUS_READY, EphemeralJobStore::STATUS_FAILED, EphemeralJobStore::STATUS_CANCELLED], true)) {
            return response()->json(['data' => $this->formatJobStatus($job)]);
        }

        $updated = $this->jobStore->updateJob($id, [
            'status' => EphemeralJobStore::STATUS_CANCELLED,
            'status_message' => 'Cancelled',
            'cancelled_at' => now()->toIso8601String(),
        ]);

        return response()->json(['data' => $this->formatJobStatus($updated ?? $job)]);
    }

    public function streamMedia(Request $request): StreamedResponse|JsonResponse
    {
        $validated = $request->validate([
            'analysis_id' => ['required', 'uuid'],
            'category' => ['required', 'in:video_audio,video_only,audio_only,image,thumbnail'],
            'format_id' => ['nullable', 'string', 'max:80'],
            'role' => ['nullable', 'in:primary,audio'],
            'inline' => ['nullable', 'boolean'],
        ]);

        $analysis = $this->jobStore->findAnalysis($validated['analysis_id']);
        if (!$analysis) {
            return response()->json(['message' => 'Media analysis expired. Please analyze the URL again.'], 404);
        }

        if ($validated['category'] === 'thumbnail') {
            $thumbUrl = $analysis['thumbnail_url'] ?? null;
            if (!$thumbUrl) {
                return response()->json(['message' => 'Thumbnail URL is unavailable.'], 404);
            }
            $selected = ['url' => $thumbUrl, 'format' => strtolower(pathinfo((string) parse_url($thumbUrl, PHP_URL_PATH), PATHINFO_EXTENSION) ?: 'jpg')];
            $targetUrl = $thumbUrl;
        } else {
            if (($analysis['eligibility'] ?? '') !== 'supported') {
                return response()->json([
                    'message' => 'This media is restricted and cannot be streamed.',
                ], 403);
            }

            $list = ($analysis['formats_json'] ?? [])[$validated['category']] ?? [];
            $selected = null;
            foreach ($list as $item) {
                if (($item['id'] ?? null) === ($validated['format_id'] ?? null)) {
                    $selected = $item;
                    break;
                }
            }
            if (!$selected && !empty($list)) {
                $selected = $list[0];
            }

            $targetUrl = ($validated['role'] ?? 'primary') === 'audio'
                ? ($selected['audio_source_url'] ?? null)
                : ($selected['url'] ?? null);
        }

        if (!$targetUrl) {
            return response()->json(['message' => 'Requested stream URL is unavailable.'], 404);
        }

        try {
            $safeUrl = $this->urlSecurity->validateAndAssertSafe($targetUrl);
        } catch (Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        $ext = strtolower((string) ($selected['format'] ?? 'mp4'));
        $baseTitle = Str::slug(Str::limit($analysis['title'] ?: 'akaria-media', 60, '')) ?: 'akaria-media';
        $filename = "{$baseTitle}.{$ext}";
        $disposition = $request->boolean('inline') ? 'inline' : 'attachment';

        $mimeMap = [
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'mkv' => 'video/x-matroska',
            'mov' => 'video/quicktime',
            'm4v' => 'video/x-m4v',
            'mp3' => 'audio/mpeg',
            'm4a' => 'audio/mp4',
            'aac' => 'audio/aac',
            'wav' => 'audio/wav',
            'ogg' => 'audio/ogg',
            'opus' => 'audio/opus',
            'flac' => 'audio/flac',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'avif' => 'image/avif',
            'gif' => 'image/gif',
        ];
        $contentType = $mimeMap[$ext] ?? 'application/octet-stream';

        $headers = ($validated['role'] ?? 'primary') === 'audio'
            ? ($selected['audio_http_headers'] ?? $selected['http_headers'] ?? [])
            : ($selected['http_headers'] ?? []);

        $rangeHeader = $request->header('Range');
        $responseHeaders = [
            'Content-Type' => $contentType,
            'Content-Disposition' => "{$disposition}; filename=\"{$filename}\"",
            'Accept-Ranges' => 'bytes',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
            'X-Robots-Tag' => 'noindex, nofollow',
        ];

        $statusCode = $rangeHeader ? 206 : 200;

        return response()->stream(function () use ($safeUrl, $headers, $rangeHeader) {
            @set_time_limit(0);
            while (ob_get_level() > 0) {
                @ob_end_flush();
            }

            $ch = curl_init($safeUrl);
            $caBundle = storage_path('certs/cacert.pem');
            $ua = str_replace(["\r", "\n"], '', (string) ($headers['User-Agent'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36'));
            $curlHeaders = [];
            if (!empty($headers['Referer'])) {
                $curlHeaders[] = 'Referer: ' . str_replace(["\r", "\n"], '', (string) $headers['Referer']);
            }
            if ($rangeHeader) {
                $curlHeaders[] = 'Range: ' . str_replace(["\r", "\n"], '', (string) $rangeHeader);
            }
            $upstreamError = false;
            $opts = [
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_TIMEOUT => (int) config('mediagrab.download_timeout_seconds', 300),
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_HTTP_VERSION => defined('CURL_HTTP_VERSION_2TLS') ? CURL_HTTP_VERSION_2TLS : CURL_HTTP_VERSION_1_1,
                CURLOPT_BUFFERSIZE => 524288,
                CURLOPT_TCP_KEEPALIVE => 1,
                CURLOPT_TCP_NODELAY => 1,
                CURLOPT_USERAGENT => $ua,
                CURLOPT_HTTPHEADER => $curlHeaders,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_HEADERFUNCTION => function ($ch, $headerLine) use (&$upstreamError) {
                    $len = strlen($headerLine);
                    if (preg_match('#^HTTP/\S+\s+(\d{3})#', trim($headerLine), $sm)) {
                        $code = (int) $sm[1];
                        $upstreamError = $code >= 400;
                        return $len;
                    }
                    $parts = explode(':', $headerLine, 2);
                    if (count($parts) === 2 && !$upstreamError) {
                        $name = strtolower(trim($parts[0]));
                        $val = trim($parts[1]);
                        if (in_array($name, ['content-length', 'content-range', 'content-type'], true) && !headers_sent()) {
                            header("{$parts[0]}: {$val}");
                        }
                    }
                    return $len;
                },
                CURLOPT_WRITEFUNCTION => function ($ch, $chunk) use (&$upstreamError) {
                    if ($upstreamError) {
                        return 0;
                    }
                    echo $chunk;
                    if (ob_get_level() > 0) {
                        @ob_flush();
                    }
                    flush();
                    return strlen($chunk);
                },
            ];
            if (is_file($caBundle)) {
                $opts[CURLOPT_CAINFO] = $caBundle;
            }
            if (defined('CURLSSLOPT_NATIVE_CA')) {
                $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
            }
            curl_setopt_array($ch, $opts);
            curl_exec($ch);
            curl_close($ch);
        }, $statusCode, $responseHeaders);
    }

    public function downloadFile(string $token): BinaryFileResponse|JsonResponse
    {
        $jobId = Cache::store('file')->get('mg_dl_token:' . $token);
        if (!is_string($jobId)) {
            return response()->json(['message' => 'Download link is invalid or has expired.'], 404);
        }

        $job = $this->jobStore->findJob($jobId);
        if (!$job || ($job['status'] ?? null) !== EphemeralJobStore::STATUS_READY || empty($job['output_path']) || !is_file($job['output_path'])) {
            return response()->json(['message' => 'Download link is invalid or has expired.'], 404);
        }

        if (!empty($job['expires_at']) && strtotime((string) $job['expires_at']) <= time()) {
            $this->storage->deleteJobDir($job['id']);
            return response()->json(['message' => 'Download link has expired.'], 410);
        }

        return response()->download(
            $job['output_path'],
            $job['output_filename'] ?: 'akaria_file',
            [
                'Content-Type' => $job['output_mime'] ?: 'application/octet-stream',
                'X-Robots-Tag' => 'noindex, nofollow',
            ]
        );
    }

    private function formatAnalysisResponse(array $analysis): array
    {
        return [
            'id' => $analysis['id'],
            'platform' => $analysis['platform'],
            'platform_name' => $analysis['metadata_json']['platform_name'] ?? ucfirst((string) $analysis['platform']),
            'media_id' => $analysis['media_id'] ?? null,
            'media_type' => $analysis['media_type'] ?? null,
            'title' => $analysis['title'] ?? '',
            'creator' => $analysis['creator'] ?? null,
            'thumbnail' => $analysis['thumbnail_url'] ?? null,
            'duration' => $analysis['duration'] ?? null,
            'width' => $analysis['width'] ?? null,
            'height' => $analysis['height'] ?? null,
            'aspect_ratio' => $analysis['aspect_ratio'] ?? null,
            'eligibility' => $analysis['eligibility'] ?? 'supported',
            'eligibility_reason' => $analysis['eligibility_reason'] ?? null,
            'formats' => $analysis['formats_json'] ?? [],
            'carousel_items' => $analysis['metadata_json']['carousel_items'] ?? [],
            'embed_url' => $analysis['metadata_json']['embed_url'] ?? null,
            'normalized_url' => $analysis['metadata_json']['normalized_url'] ?? null,
            'expires_at' => $analysis['expires_at'] ?? null,
        ];
    }

    private function formatJobStatus(array $job): array
    {
        return [
            'job_id' => $job['id'],
            'status' => $job['status'],
            'progress' => $job['progress'],
            'status_message' => $job['status_message'],
            'eta_seconds' => $job['eta_seconds'] ?? null,
            'output_filename' => $job['output_filename'] ?? null,
            'output_size' => $job['output_size'] ?? null,
            'download_url' => (($job['status'] ?? null) === EphemeralJobStore::STATUS_READY && !empty($job['download_token']))
                ? route('api.v1.downloads.file', ['token' => $job['download_token']])
                : null,
            'expires_at' => $job['expires_at'] ?? null,
            'error_message' => $job['error_message'] ?? null,
        ];
    }
}
