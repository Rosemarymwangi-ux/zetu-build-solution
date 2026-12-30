<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

if (!is_authenticated()) {
    header('Location: ' . url('admin/login.php'), true, 303);
    exit;
}

$postedToken = is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : null;
if (!verify_csrf_token($postedToken)) {
    http_response_code(403);
    exit('Your sign-out form expired. Reload the page and try again.');
}

$adminId = current_admin_id();
if ($adminId !== null) {
    try {
        $connection = Database::getInstance()->getConnection();
        log_admin_auth_event($connection, 'admin_logout', $adminId);
    } catch (PDOException | RuntimeException $exception) {
        error_log('Administrator sign-out could not be logged: ' . $exception->getMessage());
    }
}

logout_admin();
header('Location: ' . url('admin/login.php?logged_out=1'), true, 303);
exit;
