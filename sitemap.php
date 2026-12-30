<?php
declare(strict_types=1);

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/includes/functions.php';

$entries = [
    '',
    'about.php',
    'services.php',
    'projects.php',
    'gallery.php',
    'testimonials.php',
    'contact.php',
    'request-quote.php',
    'privacy-policy.php',
    'cookie-policy.php',
    'terms.php',
];
$databaseUnavailable = false;

try {
    $connection = Database::getInstance()->getConnection();
    $serviceStatement = $connection->query(
        "SELECT slug FROM services WHERE status = 'published' ORDER BY sort_order ASC, name ASC"
    );
    foreach ($serviceStatement->fetchAll(PDO::FETCH_COLUMN) as $slug) {
        if (is_string($slug) && preg_match('/^[a-z0-9][a-z0-9-]{0,169}$/D', $slug) === 1) {
            $entries[] = 'service-details.php?slug=' . rawurlencode($slug);
        }
    }

    $projectStatement = $connection->query(
        "SELECT slug FROM projects WHERE status = 'published' ORDER BY created_at DESC"
    );
    foreach ($projectStatement->fetchAll(PDO::FETCH_COLUMN) as $slug) {
        if (is_string($slug) && preg_match('/^[a-z0-9][a-z0-9-]{0,199}$/D', $slug) === 1) {
            $entries[] = 'project-details.php?slug=' . rawurlencode($slug);
        }
    }
} catch (PDOException | RuntimeException $exception) {
    error_log('Sitemap dynamic entries could not be loaded: ' . $exception->getMessage());
    $databaseUnavailable = true;
}

if ($databaseUnavailable) {
    http_response_code(503);
}

header('Content-Type: application/xml; charset=UTF-8');
header('X-Robots-Tag: noindex, follow');

$entries = array_values(array_unique($entries));
echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
echo "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
foreach ($entries as $entry) {
    $location = htmlspecialchars(canonical_url($entry), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    echo "  <url><loc>{$location}</loc></url>\n";
}
echo "</urlset>\n";