<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/form-helpers.php';

header('Cache-Control: no-store, private');
header('Pragma: no-cache');

if (is_authenticated()) {
    require_authentication();
    header('Location: ' . url('admin/index.php'), true, 303);
    exit;
}

$requestMethod = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
if (!in_array($requestMethod, ['GET', 'POST'], true)) {
    header('Allow: GET, POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$email = '';
$loginError = null;
if ($requestMethod === 'POST') {
    $email = strtolower(form_input_text($_POST, 'email'));
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
    $postedToken = is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : null;

    if (!verify_csrf_token($postedToken)) {
        http_response_code(403);
        $loginError = 'Your sign-in form expired. Reload the page and try again.';
    } else {
        $adminSessionStarted = false;
        try {
            $connection = Database::getInstance()->getConnection();
            if (!admin_login_attempt_allowed($connection, $email)) {
                log_admin_auth_event($connection, 'admin_login_rate_limited', null, $email);
                http_response_code(429);
                $loginError = 'Too many sign-in attempts. Try again later.';
            } elseif (
                strlen($email) > 190
                || filter_var($email, FILTER_VALIDATE_EMAIL) === false
                || $password === ''
                || strlen($password) > ADMIN_PASSWORD_MAX_BYTES
            ) {
                log_admin_auth_event($connection, 'admin_login_failure', null, $email);
                http_response_code(401);
                $loginError = 'Email or password is incorrect.';
            } else {
                $admin = authenticate_admin($connection, $email, $password);
                if ($admin === null) {
                    log_admin_auth_event($connection, 'admin_login_failure', null, $email);
                    http_response_code(401);
                    $loginError = 'Email or password is incorrect.';
                } else {
                    login_admin($admin);
                    $adminSessionStarted = true;
                    $connection->beginTransaction();

                    $lastLogin = $connection->prepare(
                        'UPDATE admins SET last_login_at = UTC_TIMESTAMP() WHERE id = :id AND status = :status'
                    );
                    $lastLogin->execute(['id' => $admin['id'], 'status' => 'active']);
                    if ($lastLogin->rowCount() !== 1) {
                        throw new RuntimeException('The administrator account changed during sign-in.');
                    }

                    log_admin_auth_event($connection, 'admin_login_success', $admin['id'], $email);
                    clear_admin_login_attempts($connection, $email);
                    $connection->commit();

                    header('Location: ' . url('admin/index.php'), true, 303);
                    exit;
                }
            }
        } catch (PDOException | RuntimeException $exception) {
            if (isset($connection) && $connection->inTransaction()) {
                $connection->rollBack();
            }
            if ($adminSessionStarted) {
                logout_admin();
            }
            error_log('Administrator sign-in could not be completed: ' . $exception->getMessage());
            http_response_code(503);
            $loginError = 'Sign-in is temporarily unavailable. Please try again later.';
        }
    }
}

$csrfField = csrf_field();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Administrator Sign In | <?= h(APP_NAME) ?></title>
    <link rel="stylesheet" href="<?= h(asset_url('css/admin.css')) ?>">
</head>
<body>
    <main>
        <p><?= h(APP_SHORT_NAME) ?> · <?= h(APP_NAME) ?></p>
        <h1>Administrator sign in</h1>
        <?php if (($_GET['logged_out'] ?? null) === '1'): ?>
            <p role="status">You have been signed out.</p>
        <?php endif; ?>
        <?php if ($loginError !== null): ?>
            <p role="alert"><?= h($loginError) ?></p>
        <?php endif; ?>
        <form action="<?= h(url('admin/login.php')) ?>" method="post">
            <?= $csrfField ?>
            <div>
                <label for="admin-email">Email address</label>
                <input
                    id="admin-email"
                    name="email"
                    type="email"
                    maxlength="190"
                    autocomplete="username"
                    required
                    value="<?= h($email) ?>"
                >
            </div>
            <div>
                <label for="admin-password">Password</label>
                <input
                    id="admin-password"
                    name="password"
                    type="password"
                    autocomplete="current-password"
                    required
                >
            </div>
            <button type="submit">Sign in</button>
        </form>
    </main>
</body>
</html>
