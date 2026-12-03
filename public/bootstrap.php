<?php
declare(strict_types=1);

ini_set('display_errors', '0');
header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
header('Cache-Control: no-store');
if (($_SERVER['HTTPS'] ?? '') === 'on') {
    header('Strict-Transport-Security: max-age=31536000');
}

if (PHP_VERSION_ID < 80512) {
    http_response_code(503);
    exit('Service temporarily unavailable.');
}

const SESSION_COOKIE = '__Host-solaris_site';
define('PRIVATE_DIR', dirname(__DIR__) . '/solaris-private');

$configFile = PRIVATE_DIR . '/config.php';
$config = is_file($configFile) ? require $configFile : [];
$identity = null;
if (!empty($config['client_secret']) && !empty($config['client_id'])
    && isHttpsUrl($config['issuer'] ?? '') && isHttpsUrl($config['origin'] ?? '')) {
    $origin = parse_url($config['origin']);
    if (!isset($origin['path']) || $origin['path'] === '/') {
        $identity = $config;
        $identity['issuer'] = rtrim($config['issuer'], '/');
        $identity['origin'] = rtrim($config['origin'], '/');
    }
}

function isHttpsUrl(string $url): bool
{
    $parts = parse_url($url);
    return is_array($parts) && ($parts['scheme'] ?? '') === 'https' && !empty($parts['host'])
        && !array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))
        && filter_var($url, FILTER_VALIDATE_URL) !== false;
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function openSession(): void
{
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    session_name(SESSION_COOKIE);
    session_set_cookie_params([
        'lifetime' => 0, 'path' => '/', 'domain' => '',
        'secure' => true, 'httponly' => true, 'samesite' => 'Lax',
    ]);
    if (!session_start()) {
        http_response_code(503);
        exit('Service temporarily unavailable.');
    }
    if (isset($_SESSION['account']) && $_SESSION['account']['until'] <= time()) {
        unset($_SESSION['account']);
    }
}
