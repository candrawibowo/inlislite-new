<?php

// Entrypoint Vercel Serverless PHP untuk Laravel 13 API
// 1. Pastikan direktori sementara di /tmp tersedia karena filesystem Vercel bersifat read-only
foreach (['/tmp/views', '/tmp/storage/framework/cache', '/tmp/storage/framework/sessions', '/tmp/storage/framework/views', '/tmp/storage/logs'] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// 2. Cegah Symfony/Laravel memotong prefix "/api" dari REQUEST_URI akibat SCRIPT_NAME=/api/index.php
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require __DIR__.'/../public/index.php';
