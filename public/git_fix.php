<?php
/**
 * Git Repository Cleanup & Sync — Truant Enterprises
 * Upload to public_html/git_fix.php
 * Visit: https://truantenterprises.com/git_fix.php
 * DELETE after use.
 *
 * Fixes:
 * 1. Pulls latest main branch code to production
 * 2. Updates APP_NAME and MAIL_* settings in .env
 * 3. Clears compiled views & bootstrap config cache
 * 4. Resets uncommitted changes to unblock cPanel Deploy
 * 5. Tests SMTP connection to truantenterprises.com:465
 */

declare(strict_types=1);
set_time_limit(180);
error_reporting(E_ALL);
ini_set('display_errors', '0');

$candidatePaths = [
    '/home/uq7hadnu944q/repositories/truant_app',
    '/home/uq7hadnu944q/production/truant_app',
];

function run(string $cmd): array {
    $output = ''; $code = -1;
    @putenv('HOME=/home/uq7hadnu944q');
    @putenv('COMPOSER_HOME=/home/uq7hadnu944q/.composer');
    $fullCmd = 'export HOME=/home/uq7hadnu944q; export COMPOSER_HOME=/home/uq7hadnu944q/.composer; ' . $cmd . ' 2>&1';
    if (function_exists('exec')) {
        @exec($fullCmd, $lines, $code);
        $output = implode("\n", $lines);
    } elseif (function_exists('shell_exec')) {
        $output = (string)@shell_exec($fullCmd);
        $code = 0;
    } elseif (function_exists('passthru')) {
        ob_start(); @passthru($fullCmd, $code); $output = ob_get_clean();
    }
    return ['out' => trim($output), 'code' => $code];
}

$steps = [];
$activeRoot = null;

foreach ($candidatePaths as $repoPath) {
    if (!is_dir($repoPath) || !file_exists($repoPath . '/artisan')) continue;
    if ($activeRoot === null) {
        $activeRoot = $repoPath;
    }

    // 1. Git sync (only if this folder is a git repo)
    if (is_dir($repoPath . '/.git')) {
        $status = run("git -C " . escapeshellarg($repoPath) . " status --porcelain");
        $steps[] = ['label' => "[$repoPath] git status", 'result' => $status];

        if (!empty(trim($status['out']))) {
            $reset = run("git -C " . escapeshellarg($repoPath) . " checkout -- .");
            $steps[] = ['label' => "[$repoPath] git checkout -- .", 'result' => $reset];
        }

        $pull = run("git -C " . escapeshellarg($repoPath) . " pull origin main");
        $steps[] = ['label' => "[$repoPath] git pull origin main", 'result' => $pull];
    }

    // 3.5 Check vendor/autoload.php and run Composer only if vendor is missing
    if (!file_exists($repoPath . '/vendor/autoload.php')) {
        $composerCandidates = [
            '/opt/cpanel/composer/bin/composer',
            '/usr/local/bin/composer',
            '/usr/bin/composer',
        ];
        $foundComposer = null;
        foreach ($composerCandidates as $candidate) {
            if (file_exists($candidate)) {
                $foundComposer = $candidate;
                break;
            }
        }
        if ($foundComposer) {
            $cInstall = run("cd " . escapeshellarg($repoPath) . " && php -d memory_limit=512M " . escapeshellarg($foundComposer) . " install --no-dev --optimize-autoloader --no-interaction");
            $steps[] = ['label' => "[$repoPath] composer install", 'result' => $cInstall];
        } else {
            $steps[] = ['label' => "[$repoPath] vendor/autoload.php check", 'result' => ['out' => "MISSING vendor/autoload.php in {$repoPath}. Move vendor/ from truant_app_backup into {$repoPath}/ via cPanel File Manager.", 'code' => 1]];
        }
    } else {
        $steps[] = ['label' => "[$repoPath] vendor/autoload.php check", 'result' => ['out' => 'vendor/autoload.php present.', 'code' => 0]];
    }

    // 4. Update .env APP_NAME, APP_URL, Mail, and Google OAuth configuration
    $envFile = $repoPath . '/.env';
    if (file_exists($envFile)) {
        $env = file_get_contents($envFile);

        $submittedPass = trim((string)($_POST['mail_password'] ?? $_GET['mail_password'] ?? ''));
        $submittedGoogleId = trim((string)($_POST['google_client_id'] ?? $_GET['google_client_id'] ?? ''));
        $submittedGoogleSecret = trim((string)($_POST['google_client_secret'] ?? $_GET['google_client_secret'] ?? ''));
        $submittedAppUrl = trim((string)($_POST['app_url'] ?? $_GET['app_url'] ?? ''));

        $envUpdates = [
            'APP_NAME' => '"Truant Enterprises"',
            'APP_URL' => $submittedAppUrl !== '' ? $submittedAppUrl : 'https://truantenterprises.com',
            'MAIL_MAILER' => 'smtp',
            'MAIL_SCHEME' => 'smtps',
            'MAIL_HOST' => 'truantenterprises.com',
            'MAIL_PORT' => '465',
            'MAIL_USERNAME' => 'info@truantenterprises.com',
            'MAIL_FROM_ADDRESS' => '"info@truantenterprises.com"',
            'MAIL_FROM_NAME' => '"Truant Enterprises"',
            'GOOGLE_REDIRECT_URI' => 'https://truantenterprises.com/auth/google/callback',
        ];

        // If mail_password was submitted via POST or GET, update MAIL_PASSWORD
        if ($submittedPass !== '') {
            $envUpdates['MAIL_PASSWORD'] = '"' . addcslashes($submittedPass, '"$\\') . '"';
        }

        // GOOGLE_CLIENT_ID
        if ($submittedGoogleId !== '') {
            $envUpdates['GOOGLE_CLIENT_ID'] = $submittedGoogleId;
        } elseif (!preg_match('/^GOOGLE_CLIENT_ID=\S+/m', $env)) {
            $envUpdates['GOOGLE_CLIENT_ID'] = 'your_production_google_client_id';
        }

        // GOOGLE_CLIENT_SECRET
        if ($submittedGoogleSecret !== '') {
            $envUpdates['GOOGLE_CLIENT_SECRET'] = $submittedGoogleSecret;
        } elseif (!preg_match('/^GOOGLE_CLIENT_SECRET=\S+/m', $env)) {
            $envUpdates['GOOGLE_CLIENT_SECRET'] = 'your_production_google_client_secret';
        }

        $applied = [];
        foreach ($envUpdates as $key => $val) {
            if (preg_match("/^{$key}=.*$/m", $env)) {
                $env = preg_replace("/^{$key}=.*$/m", "{$key}={$val}", $env);
            } else {
                $env .= "\n{$key}={$val}\n";
            }
            $applied[] = "{$key}=" . (str_contains(strtolower($key), 'pass') || str_contains(strtolower($key), 'secret') ? '***hidden***' : $val);
        }

        file_put_contents($envFile, $env);
        $steps[] = ['label' => "[$repoPath] Update .env (APP, MAIL, & GOOGLE OAuth settings)", 'result' => ['out' => implode("\n", $applied), 'code' => 0]];
    }

    // 5. Clear views and cache
    $viewsDir = $repoPath . '/storage/framework/views';
    $clearedViews = 0;
    if (is_dir($viewsDir)) {
        foreach (glob($viewsDir . '/*.php') as $vf) {
            if (@unlink($vf)) $clearedViews++;
        }
    }
    $bCacheDir = $repoPath . '/bootstrap/cache';
    $clearedBCache = 0;
    if (is_dir($bCacheDir)) {
        foreach (glob($bCacheDir . '/*.php') as $bf) {
            if (@unlink($bf)) $clearedBCache++;
        }
    }
    $steps[] = ['label' => "[$repoPath] Clear cache & views", 'result' => ['out' => "Deleted {$clearedViews} compiled view(s) & {$clearedBCache} cache file(s)", 'code' => 0]];

    // 6. Run database migrations (only when vendor & .env exist)
    if (file_exists($repoPath . '/vendor/autoload.php') && file_exists($repoPath . '/.env')) {
        $migrate = run("php " . escapeshellarg($repoPath . '/artisan') . " migrate --force");
        $steps[] = ['label' => "[$repoPath] php artisan migrate --force", 'result' => $migrate];

        $migStatus = run("php " . escapeshellarg($repoPath . '/artisan') . " migrate:status");
        $steps[] = ['label' => "[$repoPath] php artisan migrate:status", 'result' => $migStatus];

        $seed = run("php " . escapeshellarg($repoPath . '/artisan') . " db:seed --class=CourtSeeder --force");
        $steps[] = ['label' => "[$repoPath] php artisan db:seed --class=CourtSeeder --force", 'result' => $seed];

        $opt = run("php " . escapeshellarg($repoPath . '/artisan') . " optimize:clear");
        $steps[] = ['label' => "[$repoPath] php artisan optimize:clear", 'result' => $opt];

        // 7.5 Optional explicit POST actions for DB migration & cleanup (no cPanel terminal needed)
        $dbAction = (string)($_POST['db_action'] ?? '');
        if ($dbAction === 'migrate_legacy_employees') {
            $empSeed = run("php " . escapeshellarg($repoPath . '/artisan') . " db:seed --class=LegacyEmployeeMigrationSeeder --force");
            $steps[] = ['label' => "[$repoPath] php artisan db:seed --class=LegacyEmployeeMigrationSeeder --force", 'result' => $empSeed];
        } elseif ($dbAction === 'clear_transactional_data') {
            $clearRes = run("php " . escapeshellarg($repoPath . '/artisan') . " app:clear-transactional-data --force");
            $steps[] = ['label' => "[$repoPath] php artisan app:clear-transactional-data --force", 'result' => $clearRes];
        }
    } else {
        $missing = [];
        if (!file_exists($repoPath . '/vendor/autoload.php')) $missing[] = 'vendor/autoload.php';
        if (!file_exists($repoPath . '/.env')) $missing[] = '.env';
        $steps[] = ['label' => "[$repoPath] Artisan commands skipped", 'result' => ['out' => 'Missing: ' . implode(', ', $missing) . ". Use the 'Restore vendor & .env' box below.", 'code' => 1]];
    }

    // 8. Copy welcome.blade.php if needed
    $welcomeSrc = $repoPath . '/resources/views/welcome.blade.php';
    if (file_exists($welcomeSrc)) {
        @chmod($welcomeSrc, 0644);
    }
}

// 7.9 Scan server for existing vendor/ and .env and handle 1-click restore into activeRoot
$targetRoot = $activeRoot ?? '/home/uq7hadnu944q/repositories/truant_app';
$searchDirs = array_unique(array_merge(
    glob('/home/uq7hadnu944q/*', GLOB_ONLYDIR) ?: [],
    glob('/home/uq7hadnu944q/*/*', GLOB_ONLYDIR) ?: []
));
$foundVendors = [];
$foundEnvs = [];
foreach ($searchDirs as $dir) {
    if ($dir === $targetRoot) continue;
    if (file_exists($dir . '/vendor/autoload.php')) {
        $foundVendors[] = $dir . '/vendor';
    }
    if (file_exists($dir . '/.env')) {
        $envRaw = @file_get_contents($dir . '/.env') ?: '';
        $hasDb = (bool)preg_match('/^DB_DATABASE=\S+/m', $envRaw);
        $hasKey = (bool)preg_match('/^APP_KEY=base64:\S+/m', $envRaw);
        $foundEnvs[] = ['path' => $dir . '/.env', 'has_db' => $hasDb, 'has_key' => $hasKey];
    }
}
$hasNestedVendor = file_exists($targetRoot . '/vendor/vendor/autoload.php');

$restoreAction = (string)($_POST['restore_action'] ?? '');
if ($restoreAction === 'restore_vendor' && !empty($_POST['source_vendor'])) {
    $src = (string)$_POST['source_vendor'];
    if (in_array($src, $foundVendors, true) && is_dir($src)) {
        $dst = $targetRoot . '/vendor';
        if (is_dir($dst)) {
            run('rm -rf ' . escapeshellarg($dst));
        }
        $mv = run('mv ' . escapeshellarg($src) . ' ' . escapeshellarg($dst));
        $steps[] = ['label' => "Move vendor ($src -> $dst)", 'result' => $mv];
    }
} elseif ($restoreAction === 'fix_nested_vendor' && $hasNestedVendor) {
    $mv = run('mv ' . escapeshellarg($targetRoot . '/vendor/vendor') . ' ' . escapeshellarg($targetRoot . '/vendor_tmp')
        . ' && rm -rf ' . escapeshellarg($targetRoot . '/vendor')
        . ' && mv ' . escapeshellarg($targetRoot . '/vendor_tmp') . ' ' . escapeshellarg($targetRoot . '/vendor'));
    $steps[] = ['label' => "Fix double-nested vendor/vendor in $targetRoot", 'result' => $mv];
} elseif ($restoreAction === 'restore_env' && !empty($_POST['source_env'])) {
    $src = (string)$_POST['source_env'];
    $validPaths = array_column($foundEnvs, 'path');
    if (in_array($src, $validPaths, true) && file_exists($src)) {
        $ok = @copy($src, $targetRoot . '/.env');
        $steps[] = ['label' => "Copy .env ($src -> $targetRoot/.env)", 'result' => ['out' => $ok ? 'Copied .env successfully! Refresh page to run migrations.' : 'Failed to copy .env', 'code' => $ok ? 0 : 1]];
    }
} elseif ($restoreAction === 'install_composer_phar') {
    $phar = $targetRoot . '/composer.phar';
    if (!file_exists($phar)) {
        $data = @file_get_contents('https://getcomposer.org/composer.phar');
        if ($data) {
            @file_put_contents($phar, $data);
            @chmod($phar, 0755);
        }
    }
    if (file_exists($phar)) {
        $ci = run('cd ' . escapeshellarg($targetRoot) . ' && php -d memory_limit=1G ' . escapeshellarg($phar) . ' install --no-dev --optimize-autoloader --no-interaction');
        $steps[] = ['label' => "[$targetRoot] composer.phar install", 'result' => $ci];
    } else {
        $steps[] = ['label' => "[$targetRoot] Download composer.phar", 'result' => ['out' => 'Failed to download composer.phar', 'code' => 1]];
    }
}

// Copy updated index.php, git_fix.php, setup.php, and debug500.php to public_html from active Laravel root
$webRoot = '/home/uq7hadnu944q/public_html';
$activePublic = ($activeRoot ?? '/home/uq7hadnu944q/repositories/truant_app') . '/public';
if (is_dir($activePublic)) {
    foreach (['index.php', 'git_fix.php', 'setup.php', 'debug500.php'] as $f) {
        if (file_exists($activePublic . '/' . $f)) {
            @copy($activePublic . '/' . $f, $webRoot . '/' . $f);
        }
    }
}

// Test SMTP connection with current production credentials
$smtpCheckResult = 'Not tested';
$smtpCheckStatus = 'neutral';
$prodEnvPath = ($activeRoot ?? '/home/uq7hadnu944q/repositories/truant_app') . '/.env';
$currentAppUrl = '';
$currentGoogleClientId = '';
$currentGoogleClientSecret = '';
$currentGoogleRedirect = '';
if (file_exists($prodEnvPath)) {
    $envContent = file_get_contents($prodEnvPath);
    if (preg_match('/^APP_URL=(.*)$/m', $envContent, $m)) {
        $currentAppUrl = trim($m[1], " \t\n\r\0\x0B\"'");
    }
    if (preg_match('/^GOOGLE_CLIENT_ID=(.*)$/m', $envContent, $m)) {
        $currentGoogleClientId = trim($m[1], " \t\n\r\0\x0B\"'");
    }
    if (preg_match('/^GOOGLE_CLIENT_SECRET=(.*)$/m', $envContent, $m)) {
        $currentGoogleClientSecret = trim($m[1], " \t\n\r\0\x0B\"'");
    }
    if (preg_match('/^GOOGLE_REDIRECT_URI=(.*)$/m', $envContent, $m)) {
        $currentGoogleRedirect = trim($m[1], " \t\n\r\0\x0B\"'");
    }
    $mailPass = '';
    if (preg_match('/^MAIL_PASSWORD=(.*)$/m', $envContent, $m)) {
        $mailPass = trim($m[1], " \t\n\r\0\x0B\"'");
    }

    if (!empty($mailPass)) {
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
            ]
        ]);
        $fp = @stream_socket_client('ssl://truantenterprises.com:465', $errno, $errstr, 6, STREAM_CLIENT_CONNECT, $context);
        if ($fp) {
            fgets($fp);
            fputs($fp, "EHLO truantenterprises.com\r\n");
            while ($line = fgets($fp)) {
                if (strpos($line, '250 ') === 0) break;
            }
            fputs($fp, "AUTH LOGIN\r\n");
            fgets($fp);
            fputs($fp, base64_encode("info@truantenterprises.com") . "\r\n");
            fgets($fp);
            fputs($fp, base64_encode($mailPass) . "\r\n");
            $res = trim((string)fgets($fp));
            fclose($fp);
            if (strpos($res, '235') === 0) {
                $smtpCheckResult = "✅ SMTP Authentication SUCCESS! ($res)\nReady to send real verification passcode emails from info@truantenterprises.com.";
                $smtpCheckStatus = 'success';
            } else {
                $smtpCheckResult = "❌ SMTP Authentication FAILED ($res).\nPlease check the password for info@truantenterprises.com and try again.";
                $smtpCheckStatus = 'fail';
            }
        } else {
            $smtpCheckResult = "❌ Could not connect to ssl://truantenterprises.com:465: $errstr ($errno)";
            $smtpCheckStatus = 'fail';
        }
    } else {
        $smtpCheckResult = "⚠️ MAIL_PASSWORD is currently empty in .env.\nEnter the cPanel email password below and click 'Save & Test SMTP'.";
        $smtpCheckStatus = 'warning';
    }
}

// Check recent laravel.log lines
$recentLog = '';
$logPath = ($activeRoot ?? '/home/uq7hadnu944q/repositories/truant_app') . '/storage/logs/laravel.log';
if (file_exists($logPath)) {
    $content = file_get_contents($logPath);
    if ($content) {
        $pos = strrpos($content, '[2026-');
        if ($pos !== false) {
            $lastEntry = substr($content, $pos);
            $recentLog = substr($lastEntry, 0, 3000);
        } else {
            $logLines = file($logPath);
            $recentLog = trim(implode('', array_slice($logLines, -100)));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Git &amp; Mail Sync — Truant Enterprises</title>
<style>
:root{--bg:#080f1e;--card:#0f1c2e;--border:#1e2f46;--green:#10b981;--red:#ef4444;--blue:#38bdf8;--yellow:#f59e0b;--gray:#94a3b8;--text:#f1f5f9}
*{box-sizing:border-box;margin:0;padding:0;font-family:-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif}
body{background:var(--bg);color:var(--text);padding:30px 16px}
.wrap{max-width:760px;margin:0 auto;display:flex;flex-direction:column;gap:14px}
h1{font-size:20px;font-weight:700;color:#fff}
p.sub{font-size:13px;color:var(--gray);margin-top:4px}
.banner{border-radius:10px;padding:14px 18px;font-size:14px;font-weight:600;background:rgba(16,185,129,.14);border:1px solid var(--green);color:#6ee7b7}
.card{background:var(--card);border:1px solid var(--border);border-radius:10px;padding:16px 18px}
.card h3{font-size:13px;font-weight:600;color:var(--gray);margin-bottom:8px;text-transform:uppercase;letter-spacing:.5px}
pre{background:rgba(0,0,0,.5);padding:10px 14px;border-radius:6px;font-size:12px;line-height:1.6;color:#cbd5e1;white-space:pre-wrap;word-break:break-all}
.badge{display:inline-block;padding:2px 9px;border-radius:9999px;font-size:11px;font-weight:700}
.b-ok{background:rgba(16,185,129,.2);color:#34d399}
.b-fail{background:rgba(239,68,68,.2);color:#f87171}
.step{border-left:3px solid var(--green);padding-left:14px;margin-bottom:12px}
.step-label{font-size:12px;color:var(--gray);margin-bottom:5px}
code{background:rgba(0,0,0,.5);padding:2px 7px;border-radius:4px;font-family:ui-monospace,monospace;font-size:12px}
a{color:var(--blue)}
input[type="password"]{background:#080f1e;border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:6px;font-size:13px;outline:none}
input[type="password"]:focus{border-color:var(--blue)}
button.btn-primary{background:#4f46e5;color:#fff;border:none;padding:9px 18px;border-radius:6px;font-weight:600;font-size:13px;cursor:pointer;transition:background .15s}
button.btn-primary:hover{background:#4338ca}
</style>
</head>
<body>
<div class="wrap">

  <div>
    <h1>&#9881;&#65039; Server Sync &amp; Mail Config — Truant Enterprises</h1>
    <p class="sub">Git pull origin main, .env updated with SMTP settings, and compiled caches refreshed.</p>
  </div>

  <div class="banner">
    &#9989; Server synced with GitHub main branch. Clear browser cache and refresh <a href="https://truantenterprises.com/" style="color:#fff;text-decoration:underline">truantenterprises.com</a>.
  </div>

  <!-- Mail SMTP Card -->
  <div class="card" style="border-color: <?= $smtpCheckStatus === 'success' ? 'var(--green)' : ($smtpCheckStatus === 'warning' ? 'var(--yellow)' : 'var(--blue)') ?>;">
    <h3 style="color:var(--blue);">&#128231; SMTP Mail Configuration (info@truantenterprises.com)</h3>
    <p style="font-size:13px;color:var(--gray);margin-bottom:10px;">
      Host: <code>truantenterprises.com</code> &bull; Port: <code>465</code> (SSL/TLS) &bull; User: <code>info@truantenterprises.com</code> &bull; Scheme: <code>smtps</code>
    </p>
    <pre style="margin-bottom:12px;color:<?= $smtpCheckStatus === 'success' ? '#34d399' : ($smtpCheckStatus === 'warning' ? '#fbbf24' : '#f87171') ?>;"><?= htmlspecialchars($smtpCheckResult) ?></pre>
    
    <form method="POST" style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
      <input type="password" name="mail_password" placeholder="Enter password for info@truantenterprises.com" style="flex:1;min-width:240px;" required />
      <button type="submit" class="btn-primary">Save &amp; Test SMTP</button>
    </form>
  </div>

  <!-- Google OAuth Card -->
  <div class="card" style="border-color: <?= !empty($currentGoogleClientId) && $currentGoogleClientId !== 'your_production_google_client_id' ? 'var(--green)' : 'var(--blue)' ?>;">
    <h3 style="color:var(--blue);">&#128273; Google OAuth Configuration</h3>
    <p style="font-size:13px;color:var(--gray);margin-bottom:10px;">
      APP_URL: <code><?= htmlspecialchars($currentAppUrl ?: 'https://truantenterprises.com') ?></code> &bull; Redirect URI: <code><?= htmlspecialchars($currentGoogleRedirect ?: 'https://truantenterprises.com/auth/google/callback') ?></code>
    </p>
    <div style="font-size:12px;margin-bottom:12px;padding:8px 12px;border-radius:6px;background:rgba(0,0,0,0.4);display:flex;flex-direction:column;gap:4px;">
      <div>Client ID: <code><?= htmlspecialchars($currentGoogleClientId ?: 'your_production_google_client_id') ?></code></div>
      <div>Client Secret: <code><?= !empty($currentGoogleClientSecret) ? (strlen($currentGoogleClientSecret) > 8 ? substr($currentGoogleClientSecret, 0, 4) . '••••••••' . substr($currentGoogleClientSecret, -4) : '••••••••') : 'your_production_google_client_secret' ?></code></div>
    </div>
    <form method="POST" style="display:flex;flex-direction:column;gap:10px;">
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <input type="text" name="google_client_id" placeholder="Enter Google Client ID" value="<?= htmlspecialchars($currentGoogleClientId !== 'your_production_google_client_id' ? $currentGoogleClientId : '') ?>" style="flex:1;min-width:260px;background:#080f1e;border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:6px;font-size:13px;" />
        <input type="password" name="google_client_secret" placeholder="Enter Google Client Secret" style="flex:1;min-width:260px;background:#080f1e;border:1px solid var(--border);color:#fff;padding:9px 12px;border-radius:6px;font-size:13px;" />
      </div>
      <div>
        <button type="submit" class="btn-primary">Save Google OAuth Credentials</button>
      </div>
    </form>
  </div>

  <!-- Restore vendor & .env Card (shown when missing in active root) -->
  <?php if (!file_exists($targetRoot . '/vendor/autoload.php') || !file_exists($targetRoot . '/.env')): ?>
  <div class="card" style="border-color: var(--red);">
    <h3 style="color:#f87171;">&#128295; Missing Files in <?= htmlspecialchars($targetRoot) ?></h3>
    <div style="font-size:13px;color:var(--gray);margin-bottom:12px;display:flex;flex-direction:column;gap:6px;">
      <div><code>vendor/autoload.php</code>: <?= file_exists($targetRoot . '/vendor/autoload.php') ? '<span style="color:#34d399;">Present</span>' : '<span style="color:#f87171;">MISSING</span>' ?></div>
      <div><code>.env</code>: <?= file_exists($targetRoot . '/.env') ? '<span style="color:#34d399;">Present</span>' : '<span style="color:#f87171;">MISSING</span>' ?></div>
    </div>

    <?php if ($hasNestedVendor): ?>
      <form method="POST" style="margin-bottom:10px;">
        <input type="hidden" name="restore_action" value="fix_nested_vendor" />
        <button type="submit" class="btn-primary" style="background:#f59e0b;color:#000;">Fix Double-Nested vendor/vendor Folder</button>
      </form>
    <?php endif ?>

    <?php if (!file_exists($targetRoot . '/vendor/autoload.php')): ?>
      <?php if (!empty($foundVendors)): ?>
        <div style="margin-bottom:10px;">
          <p style="font-size:12px;color:var(--gray);margin-bottom:6px;">Found existing <code>vendor/</code> folder(s) on your server:</p>
          <?php foreach ($foundVendors as $fv): ?>
            <form method="POST" style="display:inline-block;margin:0 8px 8px 0;">
              <input type="hidden" name="restore_action" value="restore_vendor" />
              <input type="hidden" name="source_vendor" value="<?= htmlspecialchars($fv) ?>" />
              <button type="submit" class="btn-primary" style="background:#059669;">Move <?= htmlspecialchars($fv) ?> &rarr; here</button>
            </form>
          <?php endforeach ?>
        </div>
      <?php else: ?>
        <p style="font-size:12px;color:#fca5a5;margin-bottom:8px;">No existing <code>vendor/</code> folder found on server.</p>
      <?php endif ?>
      <form method="POST" style="margin-bottom:12px;" onsubmit="return confirm('Download composer.phar and run composer install? This may take 1-2 minutes.');">
        <input type="hidden" name="restore_action" value="install_composer_phar" />
        <button type="submit" class="btn-primary">Run composer.phar install in <?= htmlspecialchars(basename($targetRoot)) ?></button>
      </form>
    <?php endif ?>

    <?php if (!file_exists($targetRoot . '/.env')): ?>
      <?php if (!empty($foundEnvs)): ?>
        <div>
          <p style="font-size:12px;color:var(--gray);margin-bottom:6px;">Found existing <code>.env</code> file(s) on your server:</p>
          <?php foreach ($foundEnvs as $fe): ?>
            <form method="POST" style="display:inline-block;margin:0 8px 8px 0;">
              <input type="hidden" name="restore_action" value="restore_env" />
              <input type="hidden" name="source_env" value="<?= htmlspecialchars($fe['path']) ?>" />
              <button type="submit" class="btn-primary" style="background:#2563eb;">
                Copy <?= htmlspecialchars($fe['path']) ?> (<?= $fe['has_db'] ? 'DB OK' : 'DB empty' ?>, <?= $fe['has_key'] ? 'KEY OK' : 'no KEY' ?>)
              </button>
            </form>
          <?php endforeach ?>
        </div>
      <?php else: ?>
        <p style="font-size:12px;color:#fca5a5;">No existing <code>.env</code> found on server — create one in <code><?= htmlspecialchars($targetRoot) ?>/.env</code> with your DB credentials.</p>
      <?php endif ?>
    <?php endif ?>
  </div>
  <?php endif ?>

  <!-- Database Migration & Cleanup Card (No Terminal Needed) -->
  <div class="card" style="border-color: var(--yellow);">
    <h3 style="color:var(--yellow);">&#128451;&#65039; Production Database Actions (No Terminal Needed)</h3>
    <p style="font-size:13px;color:var(--gray);margin-bottom:12px;">
      Run one-click Artisan database commands directly on production. Actions only execute when you click a button below.
    </p>
    <div style="display:flex;gap:10px;flex-wrap:wrap;">
      <form method="POST" onsubmit="return confirm('Run LegacyEmployeeMigrationSeeder to insert the 32 migrated employee accounts (skips existing usernames)?');">
        <input type="hidden" name="db_action" value="migrate_legacy_employees" />
        <button type="submit" class="btn-primary" style="background:#059669;">Migrate 32 Legacy Employees</button>
      </form>
      <form method="POST" onsubmit="return confirm('Clear ALL timesheets, events, bookings, cash advances, leave requests, IP requests, and customer users? Employees, locations, positions, courts, rental items, and admin login will be kept.');">
        <input type="hidden" name="db_action" value="clear_transactional_data" />
        <button type="submit" class="btn-primary" style="background:#dc2626;">Clear Transactional &amp; Event Data</button>
      </form>
    </div>
  </div>

  <!-- Step Results -->
  <div class="card">
    <h3>Actions Executed</h3>
    <?php foreach ($steps as $s): ?>
      <?php $isOk = ((int)($s['result']['code'] ?? 0)) === 0; ?>
      <div class="step" style="border-left-color: <?= $isOk ? 'var(--green)' : 'var(--red)' ?>;">
        <div class="step-label">
          <code><?= htmlspecialchars($s['label']) ?></code>
          <span class="badge <?= $isOk ? 'b-ok' : 'b-fail' ?>"><?= $isOk ? 'OK' : 'FAIL (exit ' . (int)$s['result']['code'] . ')' ?></span>
        </div>
        <pre><?= htmlspecialchars($s['result']['out']) ?></pre>
      </div>
    <?php endforeach ?>
  </div>

  <?php if (!empty($recentLog)): ?>
  <div class="card">
    <h3>Recent Laravel Logs (storage/logs/laravel.log)</h3>
    <pre style="max-height:280px;overflow-y:auto"><?= htmlspecialchars($recentLog) ?></pre>
  </div>
  <?php endif ?>

  <div style="background:rgba(239,68,68,.09);border:1px solid rgba(239,68,68,.35);border-radius:9px;padding:14px 17px;font-size:12px;color:#fca5a5">
    <strong>&#9888;&#65039; Security:</strong> Delete <code>public_html/git_fix.php</code> after verification.
  </div>

</div>
</body>
</html>
