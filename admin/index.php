<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/admin-auth.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

$admin = require_admin_page('dashboard.view');
$csrfField = csrf_field();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Access | <?= h(APP_NAME) ?></title>
</head>
<body>
    <main>
        <h1>Administrator authentication is active</h1>
        <p>Signed in as <?= h($admin['name']) ?> (<?= h($admin['role']) ?>).</p>
        <p>The dashboard and content-management modules are reserved for Phase 2.</p>
        <form action="<?= h(url('admin/logout.php')) ?>" method="post">
            <?= $csrfField ?>
            <button type="submit">Sign out</button>
        </form>
    </main>
</body>
</html>
