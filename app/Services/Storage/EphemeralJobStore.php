<?php

namespace App\Services\Storage;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Ephemeral, database-free storage for short-lived URL analyses and processing jobs.
 * Analyses live in file cache; processing job metadata lives inside each isolated
 * storage/app/temp/{jobId}/job.json directory and auto-expires automatically.
 */
class EphemeralJobStore
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_VALIDATING = 'validating';
    public const STATUS_PREPARING = 'preparing';
    public const STATUS_RETRIEVING = 'retrieving';
    public const STATUS_PROCESSING_VIDEO = 'processing_video';
    public const STATUS_PROCESSING_AUDIO = 'processing_audio';
    public const STATUS_MERGING = 'merging';
    public const STATUS_CONVERTING = 'converting';
    public const STATUS_FINALIZING = 'finalizing';
    public const STATUS_READY = 'ready';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CANCELLED = 'cancelled';

    public function __construct(private TempStorageService $storage)
    {
    }

    public function saveAnalysis(array $data, int $ttlMinutes = 30): array
    {
        $id = $data['id'] ?? (string) Str::uuid();
        $record = array_merge($data, [
            'id' => $id,
            'expires_at' => now()->addMinutes($ttlMinutes)->toIso8601String(),
        ]);

        Cache::store('file')->put($this->analysisCacheKey($id), $record, now()->addMinutes($ttlMinutes));

        return $record;
    }

    public function findAnalysis(string $id): ?array
    {
        if (!Str::isUuid($id)) {
            return null;
        }
        $record = Cache::store('file')->get($this->analysisCacheKey($id));
        return is_array($record) ? $record : null;
    }

    public function createJob(array $data): array
    {
        $id = $data['id'] ?? (string) Str::uuid();
        $now = now()->toIso8601String();
        $record = array_merge([
            'id' => $id,
            'analysis_id' => null,
            'job_type' => 'download',
            'platform' => null,
            'status' => self::STATUS_QUEUED,
            'progress' => 0,
            'status_message' => 'Queued',
            'eta_seconds' => null,
            'options_json' => [],
            'input_path' => null,
            'output_path' => null,
            'output_filename' => null,
            'output_mime' => null,
            'output_size' => null,
            'download_token' => null,
            'error_message' => null,
            'started_at' => null,
            'completed_at' => null,
            'expires_at' => null,
            'cancelled_at' => null,
            'created_at' => $now,
            'updated_at' => $now,
        ], $data, ['id' => $id]);

        $this->writeJobFile($id, $record);

        return $record;
    }

    public function findJob(string $id): ?array
    {
        $path = $this->jobFilePath($id);
        if (!$path || !is_file($path)) {
            return null;
        }
        $raw = @file_get_contents($path);
        if ($raw === false) {
            return null;
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : null;
    }

    public function updateJob(string $id, array $attributes): ?array
    {
        $existing = $this->findJob($id);
        if (!$existing) {
            return null;
        }
        $updated = array_merge($existing, $attributes, [
            'updated_at' => now()->toIso8601String(),
        ]);
        $this->writeJobFile($id, $updated);
        return $updated;
    }

    public function isCancelled(array $job): bool
    {
        return !empty($job['cancelled_at']) || ($job['status'] ?? null) === self::STATUS_CANCELLED;
    }

    private function writeJobFile(string $id, array $record): void
    {
        $dir = $this->storage->jobDir($id);
        $path = $dir . DIRECTORY_SEPARATOR . 'job.json';
        file_put_contents($path, json_encode($record, JSON_UNESCAPED_SLASHES), LOCK_EX);
    }

    private function jobFilePath(string $id): ?string
    {
        $safeId = preg_replace('/[^a-zA-Z0-9\-_]/', '', $id);
        if ($safeId === '') {
            return null;
        }
        return $this->storage->baseDir() . DIRECTORY_SEPARATOR . $safeId . DIRECTORY_SEPARATOR . 'job.json';
    }

    private function analysisCacheKey(string $id): string
    {
        return 'mg_analysis:' . $id;
    }
}
