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

start_secure_session();
$attempts = $_SESSION['_newsletter_attempts'] ?? [];
$attempts = is_array($attempts)
    ? array_values(array_filter($attempts, static fn ($time): bool => is_int($time) && $time > time() - 600))
    : [];
if (count($attempts) >= 3) {
    set_flash_message('error', 'Too many subscription attempts. Please try again later.');
    header('Location: ' . url('index.php#newsletter'), true, 303);
    exit;
}
$_SESSION['_newsletter_attempts'] = $attempts;
$_SESSION['_newsletter_attempts'][] = time();

$honeypot = $_POST['company_website'] ?? '';
$email = $_POST['email'] ?? '';
$consent = $_POST['newsletter_consent'] ?? null;
if (!is_string($honeypot) || trim($honeypot) !== '') {
    set_flash_message('error', 'The subscription could not be processed.');
    header('Location: ' . url('index.php#newsletter'), true, 303);
    exit;
}
if (
    !is_string($email)
    || strlen($email) > 190
    || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false
    || $consent !== '1'
) {
    set_flash_message('error', 'Enter a valid email address and confirm your subscription consent.');
    header('Location: ' . url('index.php#newsletter'), true, 303);
    exit;
}

try {
    $connection = Database::getInstance()->getConnection();
    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $statement = $connection->prepare(
        "INSERT INTO newsletter_subscribers
            (email, status, confirmation_token_hash, subscribed_at, unsubscribed_at)
         VALUES (:email, 'subscribed', :token_hash, UTC_TIMESTAMP(), NULL)
         ON DUPLICATE KEY UPDATE
            status = 'subscribed',
            confirmation_token_hash = VALUES(confirmation_token_hash),
            subscribed_at = UTC_TIMESTAMP(),
            unsubscribed_at = NULL"
    );
    $statement->execute([
        'email' => strtolower(trim($email)),
        'token_hash' => $tokenHash,
    ]);

    $basePath = parse_url(BASE_URL, PHP_URL_PATH);
    $cookiePath = is_string($basePath) && str_starts_with($basePath, '/')
        ? rtrim($basePath, '/') . '/'
        : '/';
    $isHttps = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && $_SERVER['HTTPS'] !== '0'
        && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    if (!setcookie('zbs_newsletter_unsubscribe', $token, [
        'expires' => time() + (365 * 86400),
        'path' => $cookiePath,
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ])) {
        throw new RuntimeException('The unsubscribe preference could not be saved in the browser.');
    }

    set_flash_message(
        'success',
        'Your subscription preference has been recorded. Email delivery is not configured; you can unsubscribe from this browser below.'
    );
} catch (PDOException | RuntimeException $exception) {
    error_log('Newsletter subscription could not be saved: ' . $exception->getMessage());
    set_flash_message('error', 'Your subscription could not be saved right now. Please try again later.');
}

header('Location: ' . url('index.php#newsletter'), true, 303);
exit;