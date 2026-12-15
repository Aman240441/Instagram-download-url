<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Media\FfmpegService;
use App\Services\Storage\TempStorageService;
use Illuminate\Http\JsonResponse;

class SystemController extends Controller
{
    public function platforms(): JsonResponse
    {
        $platforms = collect(config('platforms.items', []))
            ->sortBy('sort_order')
            ->values()
            ->map(fn (array $p) => [
                'slug' => $p['slug'],
                'name' => $p['name'],
                'is_enabled' => (bool) ($p['is_enabled'] ?? true),
                'integration_status' => $p['integration_status'] ?? 'supported',
                'status_note' => $p['status_note'] ?? '',
            ]);

        return response()->json(['data' => $platforms]);
    }

    public function health(FfmpegService $ffmpeg, TempStorageService $storage): JsonResponse
    {
        $ffmpegOk = $ffmpeg->isAvailable();
        $storageWritable = is_writable($storage->baseDir());

        return response()->json([
            'status' => ($ffmpegOk && $storageWritable) ? 'ok' : 'degraded',
            'architecture' => 'database-free',
            'storage' => $storageWritable ? 'writable' : 'error',
            'ffmpeg' => $ffmpegOk ? 'available' : 'unavailable',
            'timestamp' => now()->toIso8601String(),
        ], ($ffmpegOk && $storageWritable) ? 200 : 503);
    }
}
