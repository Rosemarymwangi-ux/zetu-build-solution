<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

function csrf_token(): string
{
    start_secure_session();
    if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . h(csrf_token()) . '">';
}

function verify_csrf_token(?string $token): bool
{
    if ($token === null || $token === '') {
        return false;
    }

    start_secure_session();
    return isset($_SESSION['_csrf_token'])
        && is_string($_SESSION['_csrf_token'])
        && hash_equals($_SESSION['_csrf_token'], $token);
}

function require_csrf_token(?string $token = null): void
{
    if ($token === null) {
        $postedToken = $_POST['_csrf_token'] ?? null;
        $token = is_string($postedToken) ? $postedToken : null;
    }

    if (!verify_csrf_token($token)) {
        http_response_code(403);
        throw new RuntimeException('The security token is missing or invalid.');
    }
}