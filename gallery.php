<?php
$requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = is_int($requestedPage) && $requestedPage > 0 ? $requestedPage : 1;
$requestedCategory = $_GET['category'] ?? '';
$requestedCategory = is_string($requestedCategory)
    && preg_match('/^[a-z0-9-]{1,200}$/', $requestedCategory) === 1
        ? $requestedCategory
        : '';

$metaOptions = [
    'title' => 'Construction Gallery',
    'description' => 'Browse published construction photographs from Zetu Build Solutions.',
];
$pageStylesheets = ['css/gallery.css'];
$pageScripts = ['js/gallery.js'];

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Gallery.php';
require_once __DIR__ . '/includes/functions.php';

$galleryItems = [];
$categories = [];
$selectedCategory = null;
$databaseUnavailable = false;
$perPage = 24;
$totalPages = 1;
$imageCount = 0;

try {
    $connection = Database::getInstance()->getConnection();
    $categories = Gallery::getPublishedCategories($connection);
    $categorySlugs = array_column($categories, 'slug');
    if ($requestedCategory !== '' && in_array($requestedCategory, $categorySlugs, true)) {
        $selectedCategory = $requestedCategory;
    }

    $imageCount = Gallery::countPublished($connection, $selectedCategory);
    $totalPages = max(1, (int) ceil($imageCount / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $galleryItems = Gallery::getPublished(
        $connection,
        $perPage,
        ($currentPage - 1) * $perPage,
        $selectedCategory
    );
} catch (RuntimeException $exception) {
    error_log('Gallery content could not be loaded: ' . $exception->getMessage());
    $databaseUnavailable = true;
}

$visibleGalleryItems = [];
foreach ($galleryItems as $item) {
    $path = is_string($item['image_path'] ?? null) ? local_asset_path($item['image_path']) : null;
    if ($path !== null) {
        $item['local_image_path'] = $path;
        $visibleGalleryItems[] = $item;
    }
}

require __DIR__ . '/includes/header.php';
?>

<section class="home-hero gallery-hero" aria-labelledby="gallery-hero-title">
    <?php $heroImage = local_asset_path('images/hero/construction-site.jpg'); ?>
    <?php if ($heroImage !== null): ?>
        <div class="home-hero__image" aria-hidden="true">
            <img src="<?= h(asset_url($heroImage)) ?>" alt="" fetchpriority="high">
        </div>
    <?php endif; ?>
    <div class="home-hero__shade" aria-hidden="true"></div>
    <div class="container home-hero__content">
        <p class="home-hero__eyebrow"><span>Project gallery</span><span class="home-hero__separator" aria-hidden="true">·</span><span>Zetu Build Solutions</span></p>
        <h1 class="home-hero__title" id="gallery-hero-title">A closer look at <span>our published work.</span></h1>
        <p class="home-hero__intro">
            Only photographs published in the ZBS gallery appear here. We do not use stock images as project photography.
        </p>
    </div>
</section>

<section class="section gallery-section" aria-labelledby="gallery-title">
    <div class="container">
        <div class="section-heading gallery-heading">
            <div>
                <p class="eyebrow">Construction in focus</p>
                <h2 class="section-heading__title" id="gallery-title">Project photographs.</h2>
            </div>
            <?php if (!$databaseUnavailable && $categories !== []): ?>
                <form class="portfolio-filter" method="get" action="<?= h(url('gallery.php')) ?>">
                    <label for="gallery-category">Filter by service</label>
                    <select id="gallery-category" name="category">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= h((string) $category['slug']) ?>"<?= $selectedCategory === $category['slug'] ? ' selected' : '' ?>>
                                <?= h((string) $category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button class="button button--secondary" type="submit">Apply filter</button>
                </form>
            <?php endif; ?>
        </div>

        <?php if ($databaseUnavailable): ?>
            <div class="content-empty-state" role="status">
                <h3>Gallery photographs are temporarily unavailable.</h3>
                <p>Please check back later.</p>
            </div>
        <?php elseif ($visibleGalleryItems === []): ?>
            <div class="content-empty-state" role="status">
                <span class="content-empty-state__mark" aria-hidden="true">ZBS</span>
                <h3><?= $imageCount > 0 ? 'Some gallery photographs are unavailable.' : 'Our gallery is being updated.' ?></h3>
                <p>
                    <?= $imageCount > 0
                        ? 'We only show published photographs whose image files are available.'
                        : 'Published construction photographs will appear here when they are available.' ?>
                </p>
            </div>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($visibleGalleryItems as $index => $item): ?>
                    <?php
                    $imageUrl = asset_url((string) $item['local_image_path']);
                    $imageAlt = trim((string) ($item['alt_text'] ?? ''));
                    $imageCaption = trim((string) ($item['caption'] ?? ''));
                    ?>
                    <figure class="gallery-card">
                        <a
                            class="gallery-item"
                            href="<?= h($imageUrl) ?>"
                            data-gallery-item
                            data-gallery-alt="<?= h($imageAlt) ?>"
                            data-gallery-caption="<?= h($imageCaption) ?>"
                            aria-label="<?= h($imageCaption !== '' ? 'View photograph: ' . $imageCaption : 'View photograph: ' . $imageAlt) ?>"
                        >
                            <img src="<?= h($imageUrl) ?>" alt="<?= h($imageAlt) ?>" loading="lazy" decoding="async">
                            <span class="gallery-item__view" aria-hidden="true">View image <span>&nearr;</span></span>
                        </a>
                        <figcaption class="gallery-card__caption">
                            <?php if (is_string($item['category_name'] ?? null) && $item['category_name'] !== ''): ?>
                                <span class="gallery-card__category"><?= h($item['category_name']) ?></span>
                            <?php endif; ?>
                            <p><?= h($imageCaption !== '' ? $imageCaption : $imageAlt) ?></p>
                            <?php if (is_string($item['project_title'] ?? null) && $item['project_title'] !== ''): ?>
                                <span class="gallery-card__project"><?= h($item['project_title']) ?></span>
                            <?php endif; ?>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Gallery pages">
                    <?php if ($currentPage > 1): ?>
                        <a class="pagination__link" href="<?= h(url('gallery.php?' . http_build_query(array_filter(['page' => $currentPage - 1, 'category' => $selectedCategory])))) ?>">Previous</a>
                    <?php endif; ?>
                    <span class="pagination__status">Page <?= h($currentPage) ?> of <?= h($totalPages) ?></span>
                    <?php if ($currentPage < $totalPages): ?>
                        <a class="pagination__link" href="<?= h(url('gallery.php?' . http_build_query(array_filter(['page' => $currentPage + 1, 'category' => $selectedCategory])))) ?>">Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<dialog class="gallery-lightbox" id="gallery-lightbox" aria-label="Gallery image viewer">
    <div class="gallery-lightbox__inner">
        <div class="gallery-lightbox__toolbar">
            <p class="gallery-lightbox__count" aria-live="polite"></p>
            <button class="gallery-lightbox__close" type="button" aria-label="Close image viewer">&times;</button>
        </div>
        <div class="gallery-lightbox__stage">
            <button class="gallery-lightbox__control gallery-lightbox__previous" type="button" aria-label="Previous image">Previous</button>
            <img class="gallery-lightbox__image" alt="">
            <button class="gallery-lightbox__control gallery-lightbox__next" type="button" aria-label="Next image">Next</button>
        </div>
        <p class="gallery-lightbox__caption"></p>
    </div>
</dialog>

<?php require __DIR__ . '/includes/footer.php'; ?>
