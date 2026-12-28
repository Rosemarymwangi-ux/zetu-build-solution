<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

function h(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Build an internal URL. BASE_URL may be a path or a configured absolute URL.
 */
function url(string $path = ''): string
{
    if (preg_match('/[\r\n]/', $path)) {
        throw new InvalidArgumentException('URL paths cannot contain line breaks.');
    }

    $base = rtrim(BASE_URL, '/');
    $relativePath = ltrim($path, '/');

    if ($relativePath === '') {
        return $base === '' ? '/' : $base . '/';
    }

    return $base . '/' . $relativePath;
}

function asset_url(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}