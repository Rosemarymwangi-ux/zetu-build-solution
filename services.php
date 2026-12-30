<?php
$metaOptions = [
    'title' => 'Construction Services',
    'description' => 'Explore building construction, structural work, masonry, renovations, terrazzo, painting, slab construction and labour supply from Zetu Build Solutions in Gatundu.',
];

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Service.php';
require_once __DIR__ . '/includes/functions.php';

$services = [];
$databaseUnavailable = false;

try {
    $connection = Database::getInstance()->getConnection();
    $services = Service::getPublished($connection, 8);
} catch (RuntimeException $exception) {
    error_log('Services page content could not be loaded: ' . $exception->getMessage());
    $databaseUnavailable = true;
}

$decodeServiceList = static function (mixed $value, string $slug, string $field): array {
    if (!is_string($value) || trim($value) === '') {
        return [];
    }

    try {
        $items = json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        error_log(sprintf('Invalid %s JSON for service "%s": %s', $field, $slug, $exception->getMessage()));
        return [];
    }

    if (!is_array($items)) {
        error_log(sprintf('Invalid %s data for service "%s": expected a JSON array.', $field, $slug));
        return [];
    }

    return array_values(array_filter(
        $items,
        static fn (mixed $item): bool => is_string($item) && trim($item) !== ''
    ));
};

$fallbackImagePath = local_asset_path('images/hero/construction-site.jpg');
$fallbackImageAvailable = $fallbackImagePath !== null;

require __DIR__ . '/includes/header.php';
?>

<section class="home-hero services-hero" aria-labelledby="services-hero-title">
    <?php if ($fallbackImageAvailable): ?>
        <div class="home-hero__image" aria-hidden="true">
            <img src="<?= h(asset_url($fallbackImagePath)) ?>" alt="" fetchpriority="high">
        </div>
    <?php endif; ?>
    <div class="home-hero__shade" aria-hidden="true"></div>
    <div class="container home-hero__content services-hero__content">
        <p class="home-hero__eyebrow">
            <span>Construction services</span>
            <span class="home-hero__separator" aria-hidden="true">·</span>
            <span>Gatundu, Kenya</span>
        </p>
        <h1 class="home-hero__title" id="services-hero-title">
            The right work, <span>built with integrity.</span>
        </h1>
        <p class="home-hero__intro">
            Practical construction services shaped around your project, its site conditions
            and the work you need done.
        </p>
        <div class="home-hero__actions">
            <a class="button button--primary button--large" href="#services-catalogue">Explore our services</a>
            <a class="button button--outline-light button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
        </div>
    </div>
</section>

<section class="section services-intro" aria-labelledby="services-intro-title">
    <div class="container services-intro__layout">
        <div>
            <p class="eyebrow">What we do</p>
            <h2 class="section-heading__title" id="services-intro-title">
                Construction support for every stage of your project.
            </h2>
        </div>
        <div class="services-intro__copy">
            <p>
                Zetu Build Solutions is based in Gatundu, Kiambu County, Kenya, and provides
                building and construction services. We listen to your requirements, clarify the work
                involved and discuss the details before agreeing on a scope.
            </p>
            <p>
                Browse our published services below. Activities and benefits are a guide;
                the exact work is confirmed for each project.
            </p>
        </div>
    </div>
</section>

<section class="section section-soft services-catalogue" id="services-catalogue" aria-labelledby="services-catalogue-title">
    <div class="container">
        <div class="section-heading services-catalogue__heading">
            <div>
                <p class="eyebrow">Our services</p>
                <h2 class="section-heading__title" id="services-catalogue-title">Ways we can help you build.</h2>
            </div>
            <p class="section-heading__text">
                From early structural work to finishing and labour support, discuss your
                requirements with our team.
            </p>
        </div>

        <?php if ($databaseUnavailable): ?>
            <div class="services-message" role="status">
                <h3>Our service information is temporarily unavailable.</h3>
                <p>Please contact ZBS directly to discuss your construction needs.</p>
                <a class="button button--primary" href="<?= h(url('contact.php')) ?>">Contact ZBS</a>
            </div>
        <?php elseif ($services === []): ?>
            <div class="services-message" role="status">
                <h3>Service information is being updated.</h3>
                <p>Contact us to discuss your construction requirements.</p>
                <a class="button button--primary" href="<?= h(url('contact.php')) ?>">Contact ZBS</a>
            </div>
        <?php else: ?>
            <div class="services-grid">
                <?php foreach ($services as $index => $service): ?>
                    <?php
                    $serviceName = (string) ($service['name'] ?? '');
                    $serviceSlug = (string) ($service['slug'] ?? '');
                    $serviceSummary = (string) ($service['summary'] ?? '');
                    $serviceDescription = trim((string) ($service['description'] ?? ''));
                    $serviceDescription = $serviceDescription !== '' ? $serviceDescription : $serviceSummary;
                    $activities = $decodeServiceList($service['key_activities'] ?? null, $serviceSlug, 'key activities');
                    $benefits = $decodeServiceList($service['customer_benefits'] ?? null, $serviceSlug, 'customer benefits');

                    $storedImagePath = is_string($service['image_path'] ?? null)
                        ? $service['image_path']
                        : null;
                    $serviceImagePath = local_asset_path($storedImagePath);
                    $usesFallbackImage = $serviceImagePath === null;
                    $serviceImagePath ??= $fallbackImagePath;
                    ?>
                    <article class="service-detail-card" id="<?= h('service-' . $serviceSlug) ?>">
                        <div class="service-detail-card__media">
                            <?php if ($serviceImagePath !== null): ?>
                                <img
                                    src="<?= h(asset_url($serviceImagePath)) ?>"
                                    alt="<?= h($usesFallbackImage ? 'Illustrative construction site photograph' : $serviceName . ' work') ?>"
                                    loading="lazy"
                                    decoding="async"
                                >
                                <?php if ($usesFallbackImage): ?>
                                    <span class="service-detail-card__image-note">Illustrative site photo</span>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="service-detail-card__image-placeholder" role="img" aria-label="Service photo not yet available">
                                    <span>Service photo coming soon</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="service-detail-card__body">
                            <p class="service-detail-card__eyebrow">Service <?= h($index + 1) ?></p>
                            <h3 class="service-detail-card__title"><?= h($serviceName) ?></h3>
                            <?php if ($serviceSummary !== ''): ?>
                                <p class="service-detail-card__summary"><?= h($serviceSummary) ?></p>
                            <?php endif; ?>
                            <p class="service-detail-card__description"><?= h($serviceDescription) ?></p>

                            <div class="service-detail-card__details">
                                <section class="service-detail-card__list" aria-label="Key activities included">
                                    <h4>Key activities included</h4>
                                    <?php if ($activities !== []): ?>
                                        <ul>
                                            <?php foreach ($activities as $activity): ?>
                                                <li><?= h($activity) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p>Activities are confirmed for the agreed project scope.</p>
                                    <?php endif; ?>
                                </section>

                                <section class="service-detail-card__list" aria-label="Customer benefits">
                                    <h4>Customer benefits</h4>
                                    <?php if ($benefits !== []): ?>
                                        <ul>
                                            <?php foreach ($benefits as $benefit): ?>
                                                <li><?= h($benefit) ?></li>
                                            <?php endforeach; ?>
                                        </ul>
                                    <?php else: ?>
                                        <p>Discuss your priorities with us before work begins.</p>
                                    <?php endif; ?>
                                </section>
                            </div>

                            <a class="button button--primary service-detail-card__quote" href="<?= h(url('request-quote.php?service=' . rawurlencode($serviceSlug))) ?>">
                                Request a Quote
                                <span aria-hidden="true">→</span>
                            </a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="services-cta" aria-labelledby="services-cta-title">
    <div class="container services-cta__inner">
        <div>
            <p class="eyebrow">Have a project in mind?</p>
            <h2 id="services-cta-title">Let’s talk about the work you need.</h2>
            <p>Share your requirements with ZBS and request a quotation for your project.</p>
        </div>
        <a class="button button--primary button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>