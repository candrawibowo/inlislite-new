<?php

// Entrypoint Vercel Serverless PHP untuk Laravel 13 API
// Pastikan direktori sementara di /tmp tersedia karena filesystem Vercel bersifat read-only
foreach (['/tmp/views', '/tmp/storage/framework/cache', '/tmp/storage/framework/sessions', '/tmp/storage/framework/views', '/tmp/storage/logs'] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

require __DIR__.'/../public/index.php';
