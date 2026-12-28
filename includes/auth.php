<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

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

    $isHttps = isset($_SERVER['HTTPS'])
        && $_SERVER['HTTPS'] !== ''
        && $_SERVER['HTTPS'] !== '0'
        && strtolower((string) $_SERVER['HTTPS']) !== 'off';
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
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
    return isset($_SESSION['admin_id']) && filter_var($_SESSION['admin_id'], FILTER_VALIDATE_INT) !== false;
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
        'SELECT id, name, email, password_hash FROM admins WHERE email = :email AND status = :status LIMIT 1'
    );
    $statement->execute(['email' => $email, 'status' => 'active']);
    $admin = $statement->fetch(PDO::FETCH_ASSOC);

    if (!is_array($admin) || !verify_password($password, (string) $admin['password_hash'])) {
        return null;
    }

    if (password_needs_rehash((string) $admin['password_hash'], PASSWORD_DEFAULT)) {
        $newHash = password_hash($password, PASSWORD_DEFAULT);
        $update = $connection->prepare('UPDATE admins SET password_hash = :password_hash WHERE id = :id');
        $update->execute(['password_hash' => $newHash, 'id' => $admin['id']]);
    }

    return [
        'id' => (int) $admin['id'],
        'name' => (string) $admin['name'],
        'email' => (string) $admin['email'],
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
