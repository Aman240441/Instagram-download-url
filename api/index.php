<?php

// Vercel Serverless PHP entry point for Laravel
if (getenv('VERCEL') || isset($_ENV['VERCEL'])) {
    $dirs = [
        '/tmp/storage/app/temp',
        '/tmp/storage/framework/cache/data',
        '/tmp/storage/framework/sessions',
        '/tmp/storage/framework/views',
        '/tmp/storage/logs',
    ];
    foreach ($dirs as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }
}

require __DIR__ . '/../public/index.php';
