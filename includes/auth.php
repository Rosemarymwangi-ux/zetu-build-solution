<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once dirname(__DIR__) . '/classes/Database.php';

const ADMIN_SESSION_IDLE_TIMEOUT = 1800;
const ADMIN_SESSION_MAX_LIFETIME = 28800;
const ADMIN_LOGIN_MAX_ATTEMPTS = 5;
const ADMIN_LOGIN_WINDOW_SECONDS = 900;
const ADMIN_PASSWORD_MAX_BYTES = 72;

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    if (headers_sent($file, $line)) {
        throw new RuntimeException("Cannot start a session after output began at {$file}:{$line}.");
    }

    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.cookie_httponly', '1');

    $basePath = parse_url(BASE_URL, PHP_URL_PATH);
    $cookiePath = is_string($basePath) && $basePath !== ''
        ? rtrim($basePath, '/') . '/'
        : '/';
    $isHttps = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && $_SERVER['HTTPS'] !== '0'
        && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => $cookiePath,
        'secure' => $isHttps,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('Unable to initialize the session.');
    }
}

function is_authenticated(): bool
{
    start_secure_session();
    $adminId = filter_var($_SESSION['admin_id'] ?? null, FILTER_VALIDATE_INT);
    $authenticatedAt = filter_var($_SESSION['admin_authenticated_at'] ?? null, FILTER_VALIDATE_INT);
    $lastActivityAt = filter_var($_SESSION['admin_last_activity_at'] ?? null, FILTER_VALIDATE_INT);
    $now = time();

    if (
        $adminId === false
        || $adminId < 1
        || $authenticatedAt === false
        || $lastActivityAt === false
        || $authenticatedAt > $now
        || $lastActivityAt > $now
        || $now - $authenticatedAt >= ADMIN_SESSION_MAX_LIFETIME
        || $now - $lastActivityAt >= ADMIN_SESSION_IDLE_TIMEOUT
    ) {
        if (isset($_SESSION['admin_id'])) {
            logout_admin();
        }
        return false;
    }

    $_SESSION['admin_last_activity_at'] = $now;
    return true;
}

function current_admin_id(): ?int
{
    return is_authenticated() ? (int) $_SESSION['admin_id'] : null;
}

function require_authentication(): void
{
    if (!is_authenticated()) {
        header('Location: ' . url('admin/login.php'));
        exit;
    }

    try {
        $connection = Database::getInstance()->getConnection();
        $statement = $connection->prepare(
            'SELECT id, name, email, role
             FROM admins
             WHERE id = :id AND status = :status
             LIMIT 1'
        );
        $statement->execute([
            'id' => (int) $_SESSION['admin_id'],
            'status' => 'active',
        ]);
        $admin = $statement->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException | RuntimeException $exception) {
        error_log('Admin session validation failed: ' . $exception->getMessage());
        http_response_code(503);
        exit('Administrator authentication is temporarily unavailable.');
    }

    if (!is_array($admin)) {
        logout_admin();
        header('Location: ' . url('admin/login.php'));
        exit;
    }

    $_SESSION['admin_name'] = (string) $admin['name'];
    $_SESSION['admin_email'] = (string) $admin['email'];
    $_SESSION['admin_role'] = (string) $admin['role'];
}

function verify_password(string $password, string $passwordHash): bool
{
    return password_verify($password, $passwordHash);
}

/**
 * Look up an active admin using a prepared statement. Returns no password data.
 */
function authenticate_admin(PDO $connection, string $email, string $password): ?array
{
    $statement = $connection->prepare(
        'SELECT id, name, email, password_hash, role, status
         FROM admins
         WHERE email = :email
         LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $admin = $statement->fetch(PDO::FETCH_ASSOC);

    if (!is_array($admin)) {
        static $dummyPasswordHash = null;
        if ($dummyPasswordHash === null) {
            $dummyPasswordHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            if (!is_string($dummyPasswordHash)) {
                throw new RuntimeException('Unable to initialize password verification.');
            }
        }
        password_verify($password, $dummyPasswordHash);
        return null;
    }

    $passwordHash = is_string($admin['password_hash'] ?? null) ? $admin['password_hash'] : '';
    if (
        $passwordHash === ''
        || !verify_password($password, $passwordHash)
        || ($admin['status'] ?? null) !== 'active'
    ) {
        return null;
    }

    if (password_needs_rehash($passwordHash, PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        if (!is_string($newHash)) {
            throw new RuntimeException('The administrator password could not be rehashed.');
        }

        $update = $connection->prepare('UPDATE admins SET password_hash = :password_hash WHERE id = :id');
        $update->execute(['password_hash' => $newHash, 'id' => $admin['id']]);
    }

    return [
        'id' => (int) $admin['id'],
        'name' => (string) $admin['name'],
        'email' => (string) $admin['email'],
        'role' => (string) $admin['role'],
    ];
}

function login_admin(array $admin): void
{
    $adminId = filter_var($admin['id'] ?? null, FILTER_VALIDATE_INT);
    if ($adminId === false || $adminId < 1) {
        throw new InvalidArgumentException('A valid admin ID is required.');
    }

    start_secure_session();
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Unable to renew the session ID.');
    }
    unset($_SESSION['_csrf_token']);
    $_SESSION['admin_id'] = $adminId;
    $_SESSION['admin_authenticated_at'] = time();
    $_SESSION['admin_last_activity_at'] = time();
    unset($_SESSION['admin_name'], $_SESSION['admin_email'], $_SESSION['admin_role']);
}

/**
 * Check one of the centralized capabilities granted to the administrator's database role.
 */
function admin_has_permission(string $role, string $permission): bool
{
    $allPermissions = [
        'dashboard.view',
        'services.manage',
        'projects.manage',
        'gallery.manage',
        'testimonials.manage',
        'enquiries.view',
        'enquiries.manage',
        'settings.manage',
        'users.manage',
    ];
    $permissionsByRole = [
        'super_admin' => $allPermissions,
        'admin' => array_values(array_diff($allPermissions, ['users.manage'])),
        'editor' => [
            'dashboard.view',
            'services.manage',
            'projects.manage',
            'gallery.manage',
            'testimonials.manage',
        ],
    ];

    return isset($permissionsByRole[$role])
        && in_array($permission, $permissionsByRole[$role], true);
}

/**
 * Enforce authentication and a role capability on an admin request.
 *
 * @return array{id: int, name: string, email: string, role: string}
 */
function require_admin_permission(string $permission): array
{
    require_authentication();

    $admin = [
        'id' => (int) $_SESSION['admin_id'],
        'name' => (string) $_SESSION['admin_name'],
        'email' => (string) $_SESSION['admin_email'],
        'role' => (string) $_SESSION['admin_role'],
    ];
    if (!admin_has_permission($admin['role'], $permission)) {
        http_response_code(403);
        exit('You are not authorized to perform this action.');
    }

    return $admin;
}

/**
 * Increment per-IP and per-email login buckets. Returns false once either bucket exceeds its limit.
 */
function admin_login_attempt_allowed(PDO $connection, string $email): bool
{
    if (!defined('APP_KEY') || strlen(APP_KEY) < 32) {
        throw new RuntimeException('APP_KEY must contain at least 32 characters to enable administrator login rate limiting.');
    }

    $clientAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    if (!is_string($clientAddress) || filter_var($clientAddress, FILTER_VALIDATE_IP) === false) {
        throw new RuntimeException('A valid client IP address is required for administrator login rate limiting.');
    }

    $normalizedEmail = strtolower(trim($email));
    $clientHashes = [
        hash_hmac('sha256', 'admin-login:ip:' . $clientAddress, APP_KEY),
        hash_hmac('sha256', 'admin-login:email:' . $normalizedEmail, APP_KEY),
    ];
    $cutoff = gmdate('Y-m-d H:i:s', time() - ADMIN_LOGIN_WINDOW_SECONDS);

    try {
        $connection->beginTransaction();
        $cleanup = $connection->prepare(
            "DELETE FROM form_rate_limits
             WHERE form_type = 'admin_login'
               AND updated_at < UTC_TIMESTAMP() - INTERVAL 30 DAY"
        );
        $cleanup->execute();

        $upsert = $connection->prepare(
            "INSERT INTO form_rate_limits
                (client_hash, form_type, window_started_at, attempt_count, updated_at)
             VALUES (:client_hash, 'admin_login', UTC_TIMESTAMP(), 1, UTC_TIMESTAMP())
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
                updated_at = UTC_TIMESTAMP()"
        );
        $read = $connection->prepare(
            "SELECT attempt_count
             FROM form_rate_limits
             WHERE client_hash = :client_hash AND form_type = 'admin_login'
             LIMIT 1"
        );

        $allowed = true;
        foreach ($clientHashes as $clientHash) {
            $upsert->execute([
                'client_hash' => $clientHash,
                'attempt_cutoff' => $cutoff,
                'window_cutoff' => $cutoff,
            ]);
            $read->execute(['client_hash' => $clientHash]);
            if ((int) $read->fetchColumn() > ADMIN_LOGIN_MAX_ATTEMPTS) {
                $allowed = false;
            }
        }

        $connection->commit();
        return $allowed;
    } catch (PDOException | RuntimeException $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    }
}

function clear_admin_login_attempts(PDO $connection, string $email): void
{
    if (!defined('APP_KEY') || strlen(APP_KEY) < 32) {
        throw new RuntimeException('APP_KEY must contain at least 32 characters to clear administrator login rate limits.');
    }

    $clientAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    if (!is_string($clientAddress) || filter_var($clientAddress, FILTER_VALIDATE_IP) === false) {
        throw new RuntimeException('A valid client IP address is required to clear administrator login rate limits.');
    }

    $clientHashes = [
        hash_hmac('sha256', 'admin-login:ip:' . $clientAddress, APP_KEY),
        hash_hmac('sha256', 'admin-login:email:' . strtolower(trim($email)), APP_KEY),
    ];
    $statement = $connection->prepare(
        "DELETE FROM form_rate_limits
         WHERE client_hash = :client_hash AND form_type = 'admin_login'"
    );
    foreach ($clientHashes as $clientHash) {
        $statement->execute(['client_hash' => $clientHash]);
    }
}

function log_admin_auth_event(
    PDO $connection,
    string $action,
    ?int $adminId = null,
    ?string $email = null
): void {
    $allowedActions = [
        'admin_login_success',
        'admin_login_failure',
        'admin_login_rate_limited',
        'admin_logout',
        'admin_provisioned',
    ];
    if (!in_array($action, $allowedActions, true)) {
        throw new InvalidArgumentException('Unsupported administrator authentication event.');
    }

    $details = [];
    if ($email !== null && defined('APP_KEY') && strlen(APP_KEY) >= 32) {
        $details['email_hash'] = hash_hmac('sha256', strtolower(trim($email)), APP_KEY);
    }
    if ($action === 'admin_provisioned') {
        $details['source'] = 'cli';
    }
    $serializedDetails = $details === []
        ? null
        : json_encode($details, JSON_THROW_ON_ERROR);

    $statement = $connection->prepare(
        'INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, details)
         VALUES (:admin_id, :action, :entity_type, :entity_id, :details)'
    );
    $statement->execute([
        'admin_id' => $adminId,
        'action' => $action,
        'entity_type' => 'admin_authentication',
        'entity_id' => $adminId,
        'details' => $serializedDetails,
    ]);
}

function logout_admin(): void
{
    start_secure_session();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'] ?? 'Lax',
        ]);
    }

    if (!session_destroy()) {
        throw new RuntimeException('Unable to destroy the session.');
    }
}
