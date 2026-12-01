<?php

require_once __DIR__ . '/../repositories/userPDO.php';

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    session_start();
}

function csrfToken(): string
{
    startSecureSession();

    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(array $postData): void
{
    startSecureSession();

    $submitted = isset($postData['csrf_token']) && is_string($postData['csrf_token'])
        ? $postData['csrf_token']
        : '';
    $expected = $_SESSION['csrf_token'] ?? '';

    if (!is_string($expected) || $expected === '' || $submitted === '' || !hash_equals($expected, $submitted)) {
        http_response_code(403);
        exit('Invalid or missing CSRF token.');
    }
}

function logoutSession(): void
{
    startSecureSession();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    session_destroy();
}

function requireLogin(PDO $pdo): array
{
    startSecureSession();

    if (!isset($_SESSION['user_id']) || !is_numeric($_SESSION['user_id'])) {
        header('Location: /security/login.php', true, 303);
        exit;
    }

    $lastActivity = isset($_SESSION['last_activity']) ? (int) $_SESSION['last_activity'] : 0;
    if ($lastActivity <= 0 || time() - $lastActivity > 1200) {
        logoutSession();
        header('Location: /security/login.php?expired=1', true, 303);
        exit;
    }

    $user = findUserById($pdo, (int) $_SESSION['user_id']);
    if (!$user || $user['status'] !== 'Active') {
        logoutSession();
        header('Location: /security/login.php?inactive=1', true, 303);
        exit;
    }

    $_SESSION['last_activity'] = time();
    $_SESSION['display_name'] = $user['username'];
    $_SESSION['role'] = $user['role'];

    return $user;
}
