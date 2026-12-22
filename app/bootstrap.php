<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$configFile = APP_ROOT . '/config/config.php';
$CONFIG = is_file($configFile)
    ? require $configFile
    : require APP_ROOT . '/config/config.example.php';
$GLOBALS['CONFIG'] = $CONFIG;

date_default_timezone_set($CONFIG['timezone'] ?? 'UTC');

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

if (session_status() === PHP_SESSION_NONE && PHP_SAPI !== 'cli') {
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'secure' => $isHttps,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    session_start();
}

function cfg(string $key, mixed $default = null): mixed
{
    $v = $GLOBALS['CONFIG'];
    foreach (explode('.', $key) as $part) {
        if (!is_array($v) || !array_key_exists($part, $v)) return $default;
        $v = $v[$part];
    }
    return $v;
}

function e(mixed $v): string
{
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
}

function db_configured(): bool
{
    return (string)cfg('db.name', '') !== '' && (string)cfg('db.user', '') !== '';
}

function db(): ?PDO
{
    static $pdo = null, $tried = false;
    if ($tried) return $pdo;
    $tried = true;
    if (!db_configured()) return null;
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        cfg('db.host', '127.0.0.1'), (int)cfg('db.port', 3306), cfg('db.name'));
    try {
        $pdo = new PDO($dsn, (string)cfg('db.user'), (string)cfg('db.pass', ''), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    } catch (PDOException $ex) {
        error_log('DB connection failed: ' . $ex->getMessage());
        $GLOBALS['DB_ERROR'] = true; // configured but unreachable: fail honestly, never fake persistence
        $pdo = null;
    }
    return $pdo;
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419);
        exit('Session expired or invalid form token. Go back and try again.');
    }
}

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function owner_key(): string
{
    $u = current_user();
    if ($u) return 'u' . (int)$u['id'];
    $sid = session_id() ?: 'cli';
    return 'g' . substr(hash('sha256', $sid), 0, 32);
}

function ip_hash(): string
{
    return hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? 'cli'));
}

function security_headers(): void
{
    if (PHP_SAPI === 'cli' || headers_sent()) return;
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; script-src 'self'; img-src 'self' data:; base-uri 'self'; form-action 'self'");
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    if ($https) header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

function audit(string $action, string $detail = ''): void
{
    $pdo = db();
    if (!$pdo) return;
    try {
        $st = $pdo->prepare('INSERT INTO audit_logs (owner_key, action, detail, ip_hash, created_at) VALUES (?,?,?,?,UTC_TIMESTAMP())');
        $st->execute([owner_key(), $action, mb_substr($detail, 0, 500), ip_hash()]);
    } catch (Throwable) { /* audit must never break the request */ }
}

function setting_get(string $key, ?string $fallback = null): ?string
{
    $pdo = db();
    if ($pdo) {
        try {
            $st = $pdo->prepare('SELECT setting_value FROM settings WHERE setting_key = ?');
            $st->execute([$key]);
            $row = $st->fetch();
            if ($row) return (string)$row['setting_value'];
        } catch (Throwable) {}
    }
    $v = cfg($key);
    return $v !== null ? (string)$v : $fallback;
}

function daily_limit(): int
{
    $u = current_user();
    $plan = $u['plan'] ?? 'free';
    $key = $plan === 'premium' ? 'premium_daily_limit' : 'free_daily_limit';
    return max(1, (int)setting_get($key, (string)cfg($key, 20)));
}
