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

function canonical_url(string $path = ''): string
{
    if (preg_match('/[\r\n]/', $path) || str_starts_with($path, '//')) {
        throw new InvalidArgumentException('Canonical paths must be local site paths.');
    }

    $relativePath = ltrim($path, '/');
    $siteBase = rtrim(SITE_URL, '/');

    if ($siteBase === '') {
        $baseParts = parse_url(BASE_URL);
        if (
            is_array($baseParts)
            && isset($baseParts['scheme'], $baseParts['host'])
            && in_array(strtolower($baseParts['scheme']), ['http', 'https'], true)
        ) {
            $siteBase = strtolower($baseParts['scheme']) . '://' . $baseParts['host'];
            if (isset($baseParts['port'])) {
                $siteBase .= ':' . $baseParts['port'];
            }
            $siteBase .= isset($baseParts['path']) ? rtrim($baseParts['path'], '/') : '';
        } else {
            $serverName = strtolower((string) ($_SERVER['SERVER_NAME'] ?? ''));
            $isIpAddress = filter_var($serverName, FILTER_VALIDATE_IP) !== false;
            $isValidHost = preg_match(
                '/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/D',
                $serverName
            ) === 1;

            if ($isIpAddress || $isValidHost) {
                $isHttps = isset($_SERVER['HTTPS'])
                    && $_SERVER['HTTPS'] !== ''
                    && $_SERVER['HTTPS'] !== '0'
                    && strtolower((string) $_SERVER['HTTPS']) !== 'off';
                $scheme = $isHttps ? 'https' : 'http';
                $port = filter_var($_SERVER['SERVER_PORT'] ?? null, FILTER_VALIDATE_INT);
                $host = filter_var($serverName, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false
                    ? '[' . $serverName . ']'
                    : $serverName;
                $siteBase = $scheme . '://' . $host;

                if (is_int($port) && $port > 0 && $port <= 65535 && !(($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443))) {
                    $siteBase .= ':' . $port;
                }
                $siteBase .= rtrim(BASE_URL, '/');
            }
        }
    }

    if ($siteBase !== '') {
        return $siteBase . ($relativePath === '' ? '/' : '/' . $relativePath);
    }

    return url($relativePath);
}

function asset_url(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function local_asset_path(?string $path): ?string
{
    if ($path === null || trim($path) === '') {
        return null;
    }

    $relativePath = str_replace('\\', '/', trim($path));
    $relativePath = preg_replace('#^/?assets/#', '', $relativePath) ?? '';
    if (
        $relativePath === ''
        || str_contains($relativePath, '..')
        || preg_match('#^[A-Za-z0-9._/-]+$#D', $relativePath) !== 1
    ) {
        return null;
    }

    $absolutePath = dirname(__DIR__) . '/assets/' . $relativePath;
    return is_file($absolutePath) ? $relativePath : null;
}

function site_setting(string $key, ?string $default = null): string
{
    static $settings = null;
    if ($settings === null) {
        $settings = [];
        try {
            require_once dirname(__DIR__) . '/classes/Database.php';
            $statement = Database::getInstance()->getConnection()->query(
                'SELECT setting_key, setting_value FROM site_settings'
            );
            foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $setting) {
                if (
                    is_string($setting['setting_key'] ?? null)
                    && is_string($setting['setting_value'] ?? null)
                ) {
                    $settings[$setting['setting_key']] = $setting['setting_value'];
                }
            }
        } catch (PDOException | RuntimeException $exception) {
            error_log('Site settings could not be loaded: ' . $exception->getMessage());
        }
    }

    $value = $settings[$key] ?? null;
    if (is_string($value) && trim($value) !== '') {
        return trim($value);
    }

    return $default ?? '';
}