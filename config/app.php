<?php
declare(strict_types=1);

require_once __DIR__ . '/constants.php';

date_default_timezone_set('Africa/Nairobi');

$applicationKey = getenv('APP_KEY');
if (!defined('APP_KEY')) {
    define('APP_KEY', $applicationKey === false ? '' : trim($applicationKey));
}

$environment = getenv('APP_ENV');
if ($environment === false || $environment === '') {
    $environment = 'development';
}

if (!defined('APP_ENV')) {
    define('APP_ENV', strtolower(trim($environment)));
}

$isProduction = APP_ENV === 'production';
error_reporting(E_ALL);
ini_set('display_errors', $isProduction ? '0' : '1');
ini_set('log_errors', '1');

$configuredBaseUrl = getenv('BASE_URL');
if ($configuredBaseUrl !== false && trim($configuredBaseUrl) !== '') {
    $configuredBaseUrl = trim($configuredBaseUrl);
    if (preg_match('/[\r\n]/', $configuredBaseUrl)) {
        throw new RuntimeException('BASE_URL contains invalid characters.');
    }

    $baseUrlParts = parse_url($configuredBaseUrl);
    if (
        $baseUrlParts === false
        || isset($baseUrlParts['query'])
        || isset($baseUrlParts['fragment'])
        || isset($baseUrlParts['user'])
        || isset($baseUrlParts['pass'])
        || (isset($baseUrlParts['scheme']) && !in_array(strtolower($baseUrlParts['scheme']), ['http', 'https'], true))
        || (isset($baseUrlParts['scheme']) && !isset($baseUrlParts['host']))
        || (!isset($baseUrlParts['scheme']) && isset($baseUrlParts['host']))
        || (!isset($baseUrlParts['scheme']) && (!str_starts_with($configuredBaseUrl, '/') || str_starts_with($configuredBaseUrl, '//')))
    ) {
        throw new RuntimeException('BASE_URL must be a root-relative site path or an HTTP(S) URL without a query or fragment.');
    }

    $baseUrl = rtrim($configuredBaseUrl, '/');
} else {
    $projectRoot = realpath(dirname(__DIR__));
    $documentRoot = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string) $_SERVER['DOCUMENT_ROOT']) : false;
    $basePath = '';

    if ($projectRoot !== false && $documentRoot !== false) {
        $normalizedRoot = rtrim(str_replace('\\', '/', $documentRoot), '/');
        $normalizedProject = str_replace('\\', '/', $projectRoot);
        if (stripos($normalizedProject, $normalizedRoot . '/') === 0) {
            $basePath = '/' . trim(substr($normalizedProject, strlen($normalizedRoot)), '/');
        }
    }

    $baseUrl = rtrim($basePath, '/');
}

if (!defined('BASE_URL')) {
    define('BASE_URL', $baseUrl);
}

$configuredSiteUrl = getenv('SITE_URL');
if ($configuredSiteUrl !== false && trim($configuredSiteUrl) !== '') {
    $configuredSiteUrl = trim($configuredSiteUrl);
    if (preg_match('/[\r\n]/', $configuredSiteUrl)) {
        throw new RuntimeException('SITE_URL contains invalid characters.');
    }

    $siteUrlParts = parse_url($configuredSiteUrl);
    if (
        $siteUrlParts === false
        || !isset($siteUrlParts['scheme'], $siteUrlParts['host'])
        || !in_array(strtolower($siteUrlParts['scheme']), ['http', 'https'], true)
        || isset($siteUrlParts['query'])
        || isset($siteUrlParts['fragment'])
        || isset($siteUrlParts['user'])
        || isset($siteUrlParts['pass'])
        || (isset($siteUrlParts['path']) && str_contains($siteUrlParts['path'], '..'))
    ) {
        throw new RuntimeException('SITE_URL must be an absolute HTTP(S) URL without credentials, query, or fragment.');
    }

    $siteUrl = rtrim($configuredSiteUrl, '/');
} else {
    $siteUrl = '';
}

if (!defined('SITE_URL')) {
    define('SITE_URL', $siteUrl);
}