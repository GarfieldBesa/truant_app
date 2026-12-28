<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Locate active Laravel root (supports cPanel repositories/truant_app, production/truant_app, and standard structure)
$laravelRoot = null;
$candidates = [
    __DIR__ . '/../repositories/truant_app',
    __DIR__ . '/../production/truant_app',
    __DIR__ . '/..',
];

foreach ($candidates as $candidate) {
    if (file_exists($candidate . '/bootstrap/app.php') && file_exists($candidate . '/vendor/autoload.php')) {
        $laravelRoot = $candidate;
        break;
    }
}

if (! $laravelRoot) {
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html><head><title>Setup Required — Truant</title><style>body{font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;background:#060d1a;color:#f1f5f9;padding:40px 20px;text-align:center;} .box{max-width:580px;margin:50px auto;background:#0d1b2e;border:1px solid #1a2d45;padding:32px;border-radius:12px;box-shadow:0 10px 25px rgba(0,0,0,0.5);} h1{font-size:22px;color:#ef4444;margin-bottom:12px;} p{color:#94a3b8;font-size:14px;line-height:1.6;margin-bottom:24px;} a{color:#060d1a;background:#38bdf8;font-weight:700;font-size:14px;padding:12px 24px;border-radius:8px;text-decoration:none;display:inline-block;} a:hover{background:#7dd3fc;}</style></head><body>';
    echo '<div class="box">';
    echo '<h1>Application Setup Required</h1>';
    echo '<p><code>vendor/autoload.php</code> or <code>bootstrap/app.php</code> was not found in <code>repositories/truant_app</code> or <code>production/truant_app</code>. Move your <code>vendor/</code> folder and <code>.env</code> into your active repository folder in cPanel File Manager, then refresh.</p>';
    echo '<a href="/git_fix.php">Open Server Sync (git_fix.php) &rarr;</a>';
    echo '</div></body></html>';
    exit;
}

// Auto-sync helper scripts to public_html if updated in the active repo's public/ folder
$repoPublic = $laravelRoot . '/public';
if (is_dir($repoPublic) && realpath($repoPublic) !== realpath(__DIR__)) {
    foreach (['git_fix.php', 'setup.php', 'debug500.php'] as $scriptFile) {
        $src = $repoPublic . '/' . $scriptFile;
        $dst = __DIR__ . '/' . $scriptFile;
        if (file_exists($src) && (!file_exists($dst) || @filemtime($src) > @filemtime($dst))) {
            @copy($src, $dst);
        }
    }
}

// 1. Determine if application is in maintenance mode
$maintenance = $laravelRoot . '/storage/framework/maintenance.php';
if (file_exists($maintenance)) {
    require $maintenance;
}

// 2. Register Composer autoloader
require $laravelRoot . '/vendor/autoload.php';

// 3. Bootstrap Laravel and handle request
/** @var Application $app */
$app = require_once $laravelRoot . '/bootstrap/app.php';

// Set public path to public_html (or local public/)
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
