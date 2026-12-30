<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/CookieConsent.php';
require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/flash-messages.php';
require_once dirname(__DIR__) . '/includes/form-helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$returnTo = 'index.php';
$requestedReturnTo = form_input_text($_POST, 'return_to');
$returnParts = parse_url($requestedReturnTo);
$allowedReturnPages = [
    'index.php',
    'about.php',
    'services.php',
    'service-details.php',
    'projects.php',
    'project-details.php',
    'gallery.php',
    'testimonials.php',
    'contact.php',
    'request-quote.php',
    'privacy-policy.php',
    'cookie-policy.php',
    'terms.php',
];
if (
    is_array($returnParts)
    && !isset($returnParts['scheme'])
    && !isset($returnParts['host'])
    && !isset($returnParts['user'])
    && !isset($returnParts['pass'])
    && !isset($returnParts['fragment'])
    && isset($returnParts['path'])
    && $returnParts['path'] === basename($returnParts['path'])
    && in_array($returnParts['path'], $allowedReturnPages, true)
) {
    $returnTo = $returnParts['path'];
    if (isset($returnParts['query'])) {
        parse_str($returnParts['query'], $returnQuery);
        $returnSlug = $returnQuery['slug'] ?? null;
        if (
            in_array($returnTo, ['service-details.php', 'project-details.php'], true)
            && count($returnQuery) === 1
            && is_string($returnSlug)
            && preg_match('/^[a-z0-9][a-z0-9-]{0,199}$/D', $returnSlug) === 1
        ) {
            $returnTo .= '?slug=' . rawurlencode($returnSlug);
        }
    }
}

if (!verify_csrf_token(is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : null)) {
    set_flash_message('error', 'Your form session expired. Please reload the page and try again.');
    form_redirect($returnTo);
}

$action = form_input_text($_POST, 'action');
$preferences = ['essential' => true, 'analytics' => false, 'marketing' => false];
if ($action === 'accept_all') {
    $preferences['analytics'] = true;
    $preferences['marketing'] = true;
} elseif ($action === 'save_custom') {
    foreach (['analytics', 'marketing'] as $category) {
        $value = $_POST[$category] ?? null;
        if ($value !== null && (!is_string($value) || $value !== '1')) {
            set_flash_message('error', 'Cookie preferences could not be validated. Please try again.');
            form_redirect($returnTo);
        }
        $preferences[$category] = $value === '1';
    }
} elseif ($action !== 'reject_optional') {
    set_flash_message('error', 'Choose a valid cookie preference.');
    form_redirect($returnTo);
}

$cookieName = 'zbs_cookie_preferences';
$visitorToken = $_COOKIE[$cookieName] ?? null;
if (!is_string($visitorToken) || preg_match('/^[a-f0-9]{64}$/D', $visitorToken) !== 1) {
    $visitorToken = bin2hex(random_bytes(32));
}

try {
    $connection = Database::getInstance()->getConnection();
    CookieConsent::save($connection, hash('sha256', $visitorToken), $preferences);

    $basePath = parse_url(BASE_URL, PHP_URL_PATH);
    $cookiePath = is_string($basePath) ? '/' . trim($basePath, '/') : '/';
    $cookiePath = $cookiePath === '/' ? '/' : rtrim($cookiePath, '/') . '/';
    $isHttps = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && $_SERVER['HTTPS'] !== '0'
        && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    $cookieSet = setcookie($cookieName, $visitorToken, [
        'expires' => time() + (180 * 24 * 60 * 60),
        'path' => $cookiePath,
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    if (!$cookieSet) {
        throw new RuntimeException('The consent preference cookie could not be set.');
    }
} catch (PDOException | RuntimeException $exception) {
    error_log('Cookie preferences could not be saved: ' . $exception->getMessage());
    set_flash_message('error', 'We could not save your cookie preferences. Please try again later.');
    form_redirect($returnTo);
}

set_flash_message('success', 'Your cookie preferences have been saved.');
form_redirect($returnTo);
