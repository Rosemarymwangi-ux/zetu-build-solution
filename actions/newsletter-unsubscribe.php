<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/flash-messages.php';

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

try {
    require_csrf_token();
} catch (RuntimeException $exception) {
    http_response_code(403);
    exit('The security token is missing or invalid. Reload the page and try again.');
}

$token = $_COOKIE['zbs_newsletter_unsubscribe'] ?? null;
$unsubscribed = false;
if (is_string($token) && preg_match('/^[a-f0-9]{64}$/D', $token) === 1) {
    try {
        $connection = Database::getInstance()->getConnection();
        $statement = $connection->prepare(
            "UPDATE newsletter_subscribers
             SET status = 'unsubscribed', confirmation_token_hash = NULL, unsubscribed_at = UTC_TIMESTAMP()
             WHERE confirmation_token_hash = :token_hash AND status = 'subscribed'"
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $unsubscribed = $statement->rowCount() === 1;
    } catch (PDOException | RuntimeException $exception) {
        error_log('Newsletter unsubscribe could not be completed: ' . $exception->getMessage());
        set_flash_message('error', 'Your unsubscribe request could not be completed. Please try again later.');
    }
}

$basePath = parse_url(BASE_URL, PHP_URL_PATH);
$cookiePath = is_string($basePath) && str_starts_with($basePath, '/')
    ? rtrim($basePath, '/') . '/'
    : '/';
$isHttps = isset($_SERVER['HTTPS'])
    && $_SERVER['HTTPS'] !== ''
    && $_SERVER['HTTPS'] !== '0'
    && strtolower((string) $_SERVER['HTTPS']) !== 'off';
setcookie('zbs_newsletter_unsubscribe', '', [
    'expires' => time() - 3600,
    'path' => $cookiePath,
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

if (!isset($_SESSION['_flash_messages']) || !is_array($_SESSION['_flash_messages'])) {
    set_flash_message(
        $unsubscribed ? 'success' : 'info',
        $unsubscribed
            ? 'This browser has been unsubscribed from the saved newsletter subscription.'
            : 'No active subscription was found for this browser.'
    );
}

header('Location: ' . url('index.php#newsletter'), true, 303);
exit;
