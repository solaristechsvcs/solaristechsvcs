<?php
declare(strict_types=1);

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;

require __DIR__ . '/bootstrap.php';

if ($identity === null) {
    http_response_code(404);
    exit('Solaris ID is unavailable.');
}

$action = $_GET['action'] ?? '';
$methods = ['login' => 'GET', 'callback' => 'GET', 'logout' => 'POST'];
if (!is_string($action) || !isset($methods[$action])) {
    http_response_code(404);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== $methods[$action]) {
    header('Allow: ' . $methods[$action]);
    http_response_code(405);
    exit;
}

openSession();
$origin = $identity['origin'];
$issuer = $identity['issuer'];
$callback = $origin . '/identity.php?action=callback';
$endpoint = $issuer . '/protocol/openid-connect';

if ($action === 'logout') {
    $csrf = $_POST['csrf'] ?? '';
    $expected = $_SESSION['account']['csrf'] ?? null;
    if (!is_string($csrf) || !is_string($expected) || !hash_equals($expected, $csrf)) {
        http_response_code(403);
        exit('Invalid sign-out request.');
    }
    $_SESSION = [];
    if (!session_destroy()) {
        http_response_code(503);
        exit('Sign-out could not be completed.');
    }
    setcookie(SESSION_COOKIE, '', [
        'expires' => time() - 3600, 'path' => '/', 'secure' => true,
        'httponly' => true, 'samesite' => 'Lax',
    ]);
    redirectTo($origin . '/');
}

if ($action === 'login') {
    $pending = [
        'state' => bin2hex(random_bytes(32)),
        'nonce' => bin2hex(random_bytes(32)),
        'verifier' => bin2hex(random_bytes(32)),
        'until' => time() + 600,
    ];
    $_SESSION['pending'] = $pending;
    session_write_close();
    redirectTo($endpoint . '/auth?' . http_build_query([
        'client_id' => $identity['client_id'],
        'redirect_uri' => $callback,
        'response_type' => 'code',
        'scope' => 'openid profile',
        'state' => $pending['state'],
        'nonce' => $pending['nonce'],
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $pending['verifier'], true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256',
    ], '', '&', PHP_QUERY_RFC3986));
}

$pending = $_SESSION['pending'] ?? null;
$state = $_GET['state'] ?? null;
if ($pending === null || $pending['until'] <= time() || !is_string($state)
    || !hash_equals($pending['state'], $state)) {
    http_response_code(400);
    exit('This sign-in request is invalid or has expired.');
}
unset($_SESSION['pending']);

try {
    $code = $_GET['code'] ?? null;
    if (!is_string($code) || $code === '' || strlen($code) > 4096 || isset($_GET['error'])
        || (isset($_GET['iss']) && $_GET['iss'] !== $issuer)) {
        throw new RuntimeException('Invalid authorization response.');
    }

    require PRIVATE_DIR . '/vendor/autoload.php';
    $tokens = requestJson($endpoint . '/token', [
        'grant_type' => 'authorization_code',
        'client_id' => $identity['client_id'],
        'client_secret' => $identity['client_secret'],
        'redirect_uri' => $callback,
        'code' => $code,
        'code_verifier' => $pending['verifier'],
    ]);
    $idToken = $tokens['id_token'] ?? null;
    if (!is_string($idToken)) {
        throw new RuntimeException('Missing ID token.');
    }
    $jwks = requestJson($endpoint . '/certs');
    $keys = array_values(array_filter($jwks['keys'] ?? [], static fn ($key): bool =>
        is_array($key) && ($key['kty'] ?? '') === 'RSA'
        && ($key['use'] ?? 'sig') === 'sig' && ($key['alg'] ?? 'RS256') === 'RS256'
    ));
    $claims = JWT::decode($idToken, JWK::parseKeySet(['keys' => $keys], 'RS256'));
    $audiences = (array) ($claims->aud ?? []);
    if (($claims->iss ?? null) !== $issuer
        || !in_array($identity['client_id'], $audiences, true)
        || ((count($audiences) > 1 || isset($claims->azp)) && ($claims->azp ?? null) !== $identity['client_id'])
        || !is_string($claims->nonce ?? null) || !hash_equals($pending['nonce'], $claims->nonce)
        || !is_string($claims->sub ?? null) || $claims->sub === ''
        || !is_int($claims->exp ?? null) || $claims->exp <= time()
        || !is_int($claims->iat ?? null) || $claims->iat > time()
        || $claims->iat < time() - 600 || $claims->iat >= $claims->exp) {
        throw new RuntimeException('Invalid ID token claims.');
    }

    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Session rotation failed.');
    }
    $name = $claims->name ?? $claims->preferred_username ?? 'Solaris user';
    $_SESSION = ['account' => [
        'subject' => $claims->sub,
        'name' => is_string($name) && $name !== '' ? $name : 'Solaris user',
        'until' => time() + 3600,
        'csrf' => bin2hex(random_bytes(32)),
    ]];
} catch (Throwable $error) {
    error_log('Solaris ID sign-in did not complete (' . get_class($error) . ').');
    $_SESSION['login_failed'] = true;
}
session_write_close();
redirectTo($origin . '/');

function redirectTo(string $url): never
{
    header('Location: ' . $url, true, 303);
    exit;
}

function requestJson(string $url, ?array $fields = null): array
{
    $body = '';
    $handle = curl_init($url);
    curl_setopt_array($handle, [
        CURLOPT_PROTOCOLS_STR => 'HTTPS',
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 4,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_SSLVERSION => CURL_SSLVERSION_TLSv1_2,
        CURLOPT_HTTPHEADER => $fields === null ? ['Accept: application/json'] :
            ['Accept: application/json', 'Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_WRITEFUNCTION => static function ($handle, string $chunk) use (&$body): int {
            if (strlen($body) + strlen($chunk) > 262144) {
                return 0;
            }
            $body .= $chunk;
            return strlen($chunk);
        },
    ]);
    if ($fields !== null) {
        curl_setopt($handle, CURLOPT_POSTFIELDS, http_build_query($fields, '', '&', PHP_QUERY_RFC3986));
    }
    if (curl_exec($handle) === false || curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 200) {
        throw new RuntimeException('Identity provider response failed.');
    }
    $data = json_decode($body, true, 32, JSON_THROW_ON_ERROR);
    if (!is_array($data)) {
        throw new RuntimeException('Invalid identity provider response.');
    }
    return $data;
}
