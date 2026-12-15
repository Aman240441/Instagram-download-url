<?php

namespace App\Services\Storage;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class TempStorageService
{
    public function baseDir(): string
    {
        $dir = storage_path('app/temp');
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public function jobDir(string $jobId): string
    {
        $safeId = preg_replace('/[^a-zA-Z0-9\-_]/', '', $jobId);
        $dir = $this->baseDir() . DIRECTORY_SEPARATOR . $safeId;
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    public function makeTempPath(string $jobId, string $filename): string
    {
        $safeName = $this->sanitizeFilename($filename);
        return $this->jobDir($jobId) . DIRECTORY_SEPARATOR . $safeName;
    }

    public function sanitizeFilename(string $filename): string
    {
        $base = basename($filename);
        $clean = preg_replace('/[^a-zA-Z0-9\.\-_]/', '_', $base);
        $clean = ltrim((string) $clean, '.');
        return $clean !== '' ? substr($clean, 0, 180) : ('media_' . Str::random(8));
    }

    public function retentionMinutes(): int
    {
        return max(5, (int) config('mediagrab.temp_retention_minutes', 30));
    }

    public function getStorageUsageBytes(): int
    {
        $base = $this->baseDir();
        if (!is_dir($base)) {
            return 0;
        }
        $total = 0;
        foreach (File::allFiles($base) as $file) {
            $total += $file->getSize();
        }
        return $total;
    }

    public function deleteJobDir(string $jobId): void
    {
        $safeId = preg_replace('/[^a-zA-Z0-9\-_]/', '', $jobId);
        if ($safeId === '') {
            return;
        }
        $dir = $this->baseDir() . DIRECTORY_SEPARATOR . $safeId;
        if (is_dir($dir)) {
            File::deleteDirectory($dir);
        }
    }

    /**
     * Clean up expired, failed, or orphaned temporary job directories.
     */
    public function cleanupExpired(): int
    {
        $deleted = 0;
        $now = now()->getTimestamp();
        $failedCutoff = now()->subMinutes(10)->getTimestamp();
        $orphanCutoff = now()->subMinutes($this->retentionMinutes() + 15)->getTimestamp();

        foreach (File::directories($this->baseDir()) as $dir) {
            $shouldDelete = false;
            $jobFile = $dir . DIRECTORY_SEPARATOR . 'job.json';

            if (is_file($jobFile)) {
                $job = json_decode((string) @file_get_contents($jobFile), true);
                if (is_array($job)) {
                    $expiresTs = !empty($job['expires_at']) ? strtotime((string) $job['expires_at']) : null;
                    $updatedTs = !empty($job['updated_at']) ? strtotime((string) $job['updated_at']) : @filemtime($dir);
                    $status = $job['status'] ?? null;

                    if ($expiresTs !== null && $expiresTs <= $now) {
                        $shouldDelete = true;
                    } elseif (in_array($status, ['failed', 'cancelled'], true) && $updatedTs <= $failedCutoff) {
                        $shouldDelete = true;
                    }
                }
            }

            if (!$shouldDelete && @filemtime($dir) < $orphanCutoff) {
                $shouldDelete = true;
            }

            if ($shouldDelete) {
                File::deleteDirectory($dir);
                $deleted++;
            }
        }

        return $deleted;
    }
}
