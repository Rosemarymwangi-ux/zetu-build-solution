<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/functions.php';

function form_input_text(array $source, string $key): string
{
    $value = $source[$key] ?? null;
    if (!is_string($value)) {
        return '';
    }

    $value = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $value) ?? '';
    return trim($value);
}

function form_text_length(string $value): ?int
{
    $length = preg_match_all('/./us', $value);
    return $length === false ? null : $length;
}

function form_preserve_values(string $sessionKey, array $values): void
{
    start_secure_session();
    $safeValues = [];

    foreach ($values as $key => $value) {
        if (is_string($key) && is_string($value)) {
            $safeValues[$key] = substr($value, 0, 10000);
        }
    }

    $_SESSION[$sessionKey] = $safeValues;
}

function form_take_values(string $sessionKey): array
{
    start_secure_session();
    $values = $_SESSION[$sessionKey] ?? [];
    unset($_SESSION[$sessionKey]);

    if (!is_array($values)) {
        return [];
    }

    return array_filter($values, static fn (mixed $value): bool => is_string($value));
}

function form_submission_is_rate_limited(
    PDO $connection,
    string $formType,
    string $sessionKey,
    int $minimumInterval
): bool
{
    if (!in_array($formType, ['contact', 'quote'], true) || $minimumInterval < 1 || $minimumInterval > 3600) {
        throw new InvalidArgumentException('Form rate-limit settings are invalid.');
    }

    start_secure_session();
    $lastSubmission = $_SESSION[$sessionKey] ?? 0;
    if (is_int($lastSubmission) && time() - $lastSubmission < $minimumInterval) {
        return true;
    }

    $statement = $connection->prepare(
        'SELECT CASE
            WHEN last_success_at IS NOT NULL AND last_success_at > :cutoff THEN 1
            ELSE 0
         END
         FROM form_rate_limits
         WHERE client_hash = :client_hash AND form_type = :form_type'
    );
    $statement->execute([
        'cutoff' => gmdate('Y-m-d H:i:s', time() - $minimumInterval),
        'client_hash' => form_rate_limit_client_hash(),
        'form_type' => $formType,
    ]);

    return (int) $statement->fetchColumn() === 1;
}

function form_submission_attempt_allowed(
    PDO $connection,
    string $formType,
    string $sessionKey,
    int $maximumAttempts,
    int $windowSeconds
): bool
{
    if (
        !in_array($formType, ['contact', 'quote'], true)
        || $maximumAttempts < 1
        || $maximumAttempts > 100
        || $windowSeconds < 1
        || $windowSeconds > 86400
    ) {
        throw new InvalidArgumentException('Form attempt-limit settings are invalid.');
    }

    start_secure_session();
    $now = time();
    $attempts = $_SESSION[$sessionKey] ?? null;

    if (
        !is_array($attempts)
        || !isset($attempts['started_at'], $attempts['count'])
        || !is_int($attempts['started_at'])
        || !is_int($attempts['count'])
        || $now - $attempts['started_at'] >= $windowSeconds
    ) {
        $attempts = ['started_at' => $now, 'count' => 0];
    }

    $attempts['count']++;
    $_SESSION[$sessionKey] = $attempts;

    $cutoff = gmdate('Y-m-d H:i:s', $now - $windowSeconds);
    $statement = $connection->prepare(
        'INSERT INTO form_rate_limits
            (client_hash, form_type, window_started_at, attempt_count, updated_at)
         VALUES (:client_hash, :form_type, UTC_TIMESTAMP(), 1, UTC_TIMESTAMP())
         ON DUPLICATE KEY UPDATE
            attempt_count = IF(
                window_started_at <= :attempt_cutoff,
                1,
                LEAST(attempt_count + 1, 65535)
            ),
            window_started_at = IF(
                window_started_at <= :window_cutoff,
                UTC_TIMESTAMP(),
                window_started_at
            ),
            updated_at = UTC_TIMESTAMP()'
    );
    $clientHash = form_rate_limit_client_hash();
    $statement->execute([
        'client_hash' => $clientHash,
        'form_type' => $formType,
        'attempt_cutoff' => $cutoff,
        'window_cutoff' => $cutoff,
    ]);

    $statement = $connection->prepare(
        'SELECT attempt_count
         FROM form_rate_limits
         WHERE client_hash = :client_hash AND form_type = :form_type'
    );
    $statement->execute([
        'client_hash' => $clientHash,
        'form_type' => $formType,
    ]);
    $clientAttempts = (int) $statement->fetchColumn();

    $cleanup = $connection->prepare(
        'DELETE FROM form_rate_limits
         WHERE updated_at < UTC_TIMESTAMP() - INTERVAL 30 DAY'
    );
    $cleanup->execute();

    return $attempts['count'] <= $maximumAttempts && $clientAttempts <= $maximumAttempts;
}

function form_record_submission(PDO $connection, string $formType, string $sessionKey): void
{
    if (!in_array($formType, ['contact', 'quote'], true)) {
        throw new InvalidArgumentException('Form type is invalid.');
    }

    start_secure_session();
    $_SESSION[$sessionKey] = time();

    $statement = $connection->prepare(
        'UPDATE form_rate_limits
         SET last_success_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
         WHERE client_hash = :client_hash AND form_type = :form_type'
    );
    $statement->execute([
        'client_hash' => form_rate_limit_client_hash(),
        'form_type' => $formType,
    ]);
}

function form_rate_limit_client_hash(): string
{
    if (!defined('APP_KEY') || strlen(APP_KEY) < 32) {
        throw new RuntimeException('APP_KEY must contain at least 32 characters to enable form rate limiting.');
    }

    $clientAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    if (!is_string($clientAddress) || filter_var($clientAddress, FILTER_VALIDATE_IP) === false) {
        throw new RuntimeException('A valid client IP address is required for form rate limiting.');
    }

    return hash_hmac('sha256', $clientAddress, APP_KEY);
}

function form_redirect(string $path): void
{
    header('Location: ' . url($path), true, 303);
    exit;
}
