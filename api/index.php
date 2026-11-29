<?php

// Suppress PHP 8.5 deprecation notices from vendor config so HTTP headers and HTML render cleanly
ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);

// Normalize front-controller server variables so Laravel never prepends /api/index.php to URLs
$publicIndex = __DIR__ . '/../public/index.php';
$_SERVER['SCRIPT_FILENAME'] = $publicIndex;
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['ORIG_SCRIPT_NAME'] = '/index.php';

if (($_SERVER['REQUEST_URI'] ?? '') === '/index.php') {
    $_SERVER['REQUEST_URI'] = '/';
}

// Forward Vercel serverless requests cleanly to Laravel's public entry point
require $publicIndex;
