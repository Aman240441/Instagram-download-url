<?php

return [
    'ffmpeg_path' => env('FFMPEG_PATH', 'ffmpeg'),
    'ffprobe_path' => env('FFPROBE_PATH', 'ffprobe'),
    'ytdlp_path' => env('YTDLP_PATH', null),

    'max_file_size_mb' => (int) env('MEDIA_MAX_FILE_SIZE_MB', 500),
    'max_duration_seconds' => (int) env('MEDIA_MAX_DURATION_SECONDS', 3600),
    'temp_retention_minutes' => (int) env('MEDIA_TEMP_RETENTION_MINUTES', 30),
    'max_storage_mb' => (int) env('MEDIA_MAX_STORAGE_MB', 10240),
    'rate_limit_per_minute' => (int) env('MEDIA_RATE_LIMIT_PER_MINUTE', 30),
    'concurrent_jobs' => (int) env('MEDIA_CONCURRENT_JOBS', 4),

    'http_timeout_seconds' => (int) env('MEDIA_HTTP_TIMEOUT', 15),
    'download_timeout_seconds' => (int) env('MEDIA_DOWNLOAD_TIMEOUT', 300),
    'ffmpeg_timeout_seconds' => (int) env('MEDIA_FFMPEG_TIMEOUT', 600),

    'supported_locales' => [
        'en' => ['name' => 'English', 'native' => 'English', 'dir' => 'ltr', 'flag' => '🇺🇸'],
        'hi' => ['name' => 'Hindi', 'native' => 'हिन्दी', 'dir' => 'ltr', 'flag' => '🇮🇳'],
        'es' => ['name' => 'Spanish', 'native' => 'Español', 'dir' => 'ltr', 'flag' => '🇪🇸'],
        'fr' => ['name' => 'French', 'native' => 'Français', 'dir' => 'ltr', 'flag' => '🇫🇷'],
        'pt' => ['name' => 'Portuguese', 'native' => 'Português', 'dir' => 'ltr', 'flag' => '🇧🇷'],
        'ar' => ['name' => 'Arabic', 'native' => 'العربية', 'dir' => 'rtl', 'flag' => '🇸🇦'],
        'de' => ['name' => 'German', 'native' => 'Deutsch', 'dir' => 'ltr', 'flag' => '🇩🇪'],
        'id' => ['name' => 'Indonesian', 'native' => 'Bahasa Indonesia', 'dir' => 'ltr', 'flag' => '🇮🇩'],
    ],
];
