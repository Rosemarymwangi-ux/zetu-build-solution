<?php
$requestedSlug = $_GET['slug'] ?? '';
$requestedSlug = is_string($requestedSlug)
    && preg_match('/^[a-z0-9][a-z0-9-]{0,169}$/D', $requestedSlug) === 1
        ? $requestedSlug
        : '';

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Service.php';
require_once __DIR__ . '/includes/functions.php';

$service = null;
$databaseUnavailable = false;
if ($requestedSlug !== '') {
    try {
        $connection = Database::getInstance()->getConnection();
        $service = Service::findPublishedBySlug($connection, $requestedSlug);
    } catch (PDOException | RuntimeException $exception) {
        error_log('Service details could not be loaded: ' . $exception->getMessage());
        $databaseUnavailable = true;
    }
}

$metaOptions = [
    'title' => $service !== null ? (string) $service['name'] : 'Service Details',
    'description' => $service !== null
        ? (string) ($service['summary'] ?? '')
        : 'View construction services available from Zetu Build Solutions in Gatundu, Kiambu County.',
    'noindex' => $databaseUnavailable || $service === null,
];
if ($service !== null) {
    $metaOptions['canonical'] = 'service-details.php?slug=' . rawurlencode((string) $service['slug']);
}

$decodeServiceList = static function (mixed $value, string $field): array {
    if (!is_string($value) || trim($value) === '') {
        return [];
    }

    try {
        $items = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        error_log('Invalid service ' . $field . ' JSON: ' . $exception->getMessage());
        return [];
    }

    if (!is_array($items)) {
        return [];
    }

    return array_values(array_filter(
        $items,
        static fn (mixed $item): bool => is_string($item) && trim($item) !== ''
    ));
};

$activities = $service !== null
    ? $decodeServiceList($service['key_activities'] ?? null, 'activity')
    : [];
$benefits = $service !== null
    ? $decodeServiceList($service['customer_benefits'] ?? null, 'benefit')
    : [];

if ($databaseUnavailable) {
    http_response_code(503);
} elseif ($service === null) {
    http_response_code(404);
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($databaseUnavailable): ?>
    <section class="section">
        <div class="container-narrow content-empty-state" role="status">
            <p class="eyebrow">Construction services</p>
            <h1>Service information is temporarily unavailable.</h1>
            <p>Please return to the service catalogue later or contact ZBS with your enquiry.</p>
            <a class="button button--primary" href="<?= h(url('services.php')) ?>">Back to services</a>
        </div>
    </section>
<?php elseif ($service === null): ?>
    <section class="section">
        <div class="container-narrow content-empty-state">
            <p class="eyebrow">Construction services</p>
            <h1>Service not found.</h1>
            <p>This service may not be published or may no longer be available.</p>
            <a class="button button--primary" href="<?= h(url('services.php')) ?>">Back to services</a>
        </div>
    </section>
<?php else: ?>
    <?php
    $serviceName = (string) $service['name'];
    $serviceSummary = trim((string) ($service['summary'] ?? ''));
    $serviceDescription = trim((string) ($service['description'] ?? ''));
    $serviceDescription = $serviceDescription !== '' ? $serviceDescription : $serviceSummary;
    $serviceImage = is_string($service['image_path'] ?? null)
        ? local_asset_path($service['image_path'])
        : null;
    ?>
    <section class="project-detail-hero service-detail-hero" aria-labelledby="service-detail-title">
        <div class="container project-detail-hero__inner">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <ol>
                    <li><a href="<?= h(url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= h(url('services.php')) ?>">Services</a></li>
                    <li aria-current="page"><?= h($serviceName) ?></li>
                </ol>
            </nav>
            <p class="eyebrow">Zetu Build Solutions · Gatundu</p>
            <h1 id="service-detail-title"><?= h($serviceName) ?></h1>
            <p><?= h($serviceSummary) ?></p>
        </div>
    </section>

    <section class="section service-detail-page">
        <div class="container project-detail-layout">
            <div class="project-detail-copy">
                <p class="eyebrow">Service overview</p>
                <h2>Work shaped around your project.</h2>
                <p><?= nl2br(h($serviceDescription)) ?></p>
                <a class="button button--primary button--large" href="<?= h(url('request-quote.php?service=' . rawurlencode((string) $service['slug']))) ?>">
                    Request a Quote
                </a>
            </div>
            <aside class="project-detail-facts service-detail-facts">
                <?php if ($serviceImage !== null): ?>
                    <img src="<?= h(asset_url($serviceImage)) ?>" alt="<?= h($serviceName . ' construction work') ?>" loading="lazy" decoding="async">
                <?php else: ?>
                    <p class="service-detail-card__image-placeholder" role="status">A service photograph is not available.</p>
                <?php endif; ?>
            </aside>
        </div>
    </section>

    <?php if ($activities !== [] || $benefits !== []): ?>
        <section class="section section-soft service-detail-lists">
            <div class="container">
                <div class="service-detail-lists__grid">
                    <?php if ($activities !== []): ?>
                        <section aria-labelledby="service-activities-title">
                            <p class="eyebrow">Scope of work</p>
                            <h2 id="service-activities-title">Key activities</h2>
                            <ul class="service-detail-list">
                                <?php foreach ($activities as $activity): ?>
                                    <li><?= h($activity) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>
                    <?php if ($benefits !== []): ?>
                        <section aria-labelledby="service-benefits-title">
                            <p class="eyebrow">For your project</p>
                            <h2 id="service-benefits-title">What this service supports</h2>
                            <ul class="service-detail-list">
                                <?php foreach ($benefits as $benefit): ?>
                                    <li><?= h($benefit) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
<?php endif; ?>

<section class="portfolio-cta">
    <div class="container portfolio-cta__inner">
        <div>
            <p class="eyebrow">Building With Integrity</p>
            <h2>Discuss your construction requirements.</h2>
            <p>Share the work you need support with and the ZBS team will follow up.</p>
        </div>
        <a class="button button--primary button--large" href="<?= h(url('request-quote.php' . ($service !== null ? '?service=' . rawurlencode((string) $service['slug']) : ''))) ?>">Request a Quote</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
