<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/functions.php';

if (APP_ENV === 'production') {
    http_response_code(404);
    exit('Not found.');
}

$expectedTables = [
    'admins',
    'services',
    'projects',
    'project_images',
    'gallery',
    'testimonials',
    'enquiries',
    'quote_requests',
    'site_settings',
    'cookie_consents',
    'newsletter_subscribers',
    'activity_logs',
    'form_rate_limits',
];
$checks = [
    'PHP is working' => true,
    'MySQL connection' => false,
    'Expected database exists' => false,
    'Required tables are available' => false,
];
$errorMessage = null;

try {
    $connection = Database::getInstance()->getConnection();
    $checks['MySQL connection'] = true;
    $checks['Expected database exists'] = $connection->query('SELECT DATABASE()')->fetchColumn() === EXPECTED_DATABASE_NAME;

    if ($checks['Expected database exists']) {
        $statement = $connection->prepare(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = :database_name'
        );
        $statement->execute(['database_name' => EXPECTED_DATABASE_NAME]);
        $availableTables = $statement->fetchAll(PDO::FETCH_COLUMN);
        $missingTables = array_values(array_diff($expectedTables, $availableTables));
        $checks['Required tables are available'] = count($missingTables) === 0;
    } else {
        $missingTables = $expectedTables;
    }
} catch (Throwable $exception) {
    error_log('Connection diagnostic failed: ' . $exception->getMessage());
    $errorMessage = 'Unable to complete database checks. Review the PHP error log and database configuration.';
    $missingTables = $expectedTables;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connection Test - <?= h(APP_NAME) ?></title>
</head>
<body>
    <main>
        <h1>Stage 1 Connection Test</h1>
        <ul>
            <?php foreach ($checks as $label => $passed): ?>
                <li><?= h($label) ?>: <strong><?= $passed ? 'PASS' : 'FAIL' ?></strong></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($missingTables !== []): ?>
            <p>Missing tables: <?= h(implode(', ', $missingTables)) ?></p>
        <?php endif; ?>
        <?php if ($errorMessage !== null): ?>
            <p><?= h($errorMessage) ?></p>
        <?php endif; ?>
        <p>Remove this diagnostic file or keep it inaccessible before production deployment.</p>
    </main>
</body>
</html>
