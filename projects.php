<?php
$requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = is_int($requestedPage) && $requestedPage > 0 ? $requestedPage : 1;
$requestedCategory = $_GET['category'] ?? '';
$requestedCategory = is_string($requestedCategory)
    && preg_match('/^[a-z0-9-]{1,200}$/', $requestedCategory) === 1
        ? $requestedCategory
        : '';

$metaOptions = [
    'title' => 'Our Projects',
    'description' => 'Explore published construction projects from Zetu Build Solutions in Gatundu, Kiambu County.',
];

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Project.php';
require_once __DIR__ . '/includes/functions.php';

$projects = [];
$categories = [];
$selectedCategory = null;
$databaseUnavailable = false;
$perPage = 9;
$totalPages = 1;
$projectCount = 0;

try {
    $connection = Database::getInstance()->getConnection();
    $categories = Project::getPublishedCategories($connection);
    $categorySlugs = array_column($categories, 'slug');
    if ($requestedCategory !== '' && in_array($requestedCategory, $categorySlugs, true)) {
        $selectedCategory = $requestedCategory;
    }

    $projectCount = Project::countPublished($connection, $selectedCategory);
    $totalPages = max(1, (int) ceil($projectCount / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $projects = Project::getPublished(
        $connection,
        $perPage,
        ($currentPage - 1) * $perPage,
        $selectedCategory
    );
} catch (RuntimeException $exception) {
    error_log('Projects page content could not be loaded: ' . $exception->getMessage());
    $databaseUnavailable = true;
}

require __DIR__ . '/includes/header.php';
?>

<section class="home-hero portfolio-hero" aria-labelledby="projects-hero-title">
    <?php $heroImage = local_asset_path('images/hero/construction-site.jpg'); ?>
    <?php if ($heroImage !== null): ?>
        <div class="home-hero__image" aria-hidden="true">
            <img src="<?= h(asset_url($heroImage)) ?>" alt="" fetchpriority="high">
        </div>
    <?php endif; ?>
    <div class="home-hero__shade" aria-hidden="true"></div>
    <div class="container home-hero__content">
        <p class="home-hero__eyebrow"><span>Our portfolio</span><span class="home-hero__separator" aria-hidden="true">·</span><span>Gatundu, Kenya</span></p>
        <h1 class="home-hero__title" id="projects-hero-title">A portfolio of <span>work we can stand behind.</span></h1>
        <p class="home-hero__intro">
            We share project details here only when they have been published by Zetu Build Solutions.
        </p>
        <div class="home-hero__actions">
            <a class="button button--primary button--large" href="#project-list">View published projects</a>
            <a class="button button--outline-light button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
        </div>
    </div>
</section>

<section class="section portfolio-section" id="project-list" aria-labelledby="projects-title">
    <div class="container">
        <div class="section-heading portfolio-heading">
            <div>
                <p class="eyebrow">Selected work</p>
                <h2 class="section-heading__title" id="projects-title">Published construction projects.</h2>
            </div>
            <?php if (!$databaseUnavailable && $categories !== []): ?>
                <form class="portfolio-filter" method="get" action="<?= h(url('projects.php')) ?>">
                    <label for="project-category">Filter by service</label>
                    <select id="project-category" name="category">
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
                <h3>Project information is temporarily unavailable.</h3>
                <p>Please check back later or contact ZBS to discuss your construction needs.</p>
                <a class="button button--primary" href="<?= h(url('contact.php')) ?>">Contact ZBS</a>
            </div>
        <?php elseif ($projects === []): ?>
            <div class="content-empty-state" role="status">
                <span class="content-empty-state__mark" aria-hidden="true">ZBS</span>
                <h3>Our project portfolio is being updated.</h3>
                <p>
                    We’ll share project information here when it is available for publication.
                    In the meantime, contact us to discuss a project you have in mind.
                </p>
                <a class="button button--primary" href="<?= h(url('request-quote.php')) ?>">Discuss your project</a>
            </div>
        <?php else: ?>
            <div class="portfolio-grid">
                <?php foreach ($projects as $project): ?>
                    <?php
                    $projectSlug = (string) $project['slug'];
                    $projectImage = is_string($project['project_image_path'] ?? null)
                        ? local_asset_path($project['project_image_path'])
                        : null;
                    if ($projectImage === null && is_string($project['cover_image_path'] ?? null)) {
                        $projectImage = local_asset_path($project['cover_image_path']);
                    }
                    $projectDescription = trim((string) ($project['description'] ?? ''));
                    $projectDescription = $projectDescription !== '' ? $projectDescription : (string) $project['summary'];
                    $completionDate = is_string($project['completed_on'] ?? null)
                        ? trim($project['completed_on'])
                        : '';
                    ?>
                    <article class="portfolio-card">
                        <a class="portfolio-card__media" href="<?= h(url('project-details.php?slug=' . rawurlencode($projectSlug))) ?>">
                            <?php if ($projectImage !== null): ?>
                                <img src="<?= h(asset_url($projectImage)) ?>" alt="<?= h('Construction work for ' . (string) $project['title']) ?>" loading="lazy" decoding="async">
                            <?php else: ?>
                                <span class="portfolio-card__placeholder" role="img" aria-label="Project photograph not available">
                                    Project photography not available
                                </span>
                            <?php endif; ?>
                            <span class="portfolio-card__view">View project <span aria-hidden="true">→</span></span>
                        </a>
                        <div class="portfolio-card__body">
                            <p class="portfolio-card__category"><?= h((string) ($project['category_name'] ?? 'Category not specified')) ?></p>
                            <h3><a href="<?= h(url('project-details.php?slug=' . rawurlencode($projectSlug))) ?>"><?= h((string) $project['title']) ?></a></h3>
                            <p class="portfolio-card__description"><?= h($projectDescription) ?></p>
                            <dl class="portfolio-card__meta">
                                <?php if (is_string($project['location'] ?? null) && trim($project['location']) !== ''): ?>
                                    <div><dt>Location</dt><dd><?= h($project['location']) ?></dd></div>
                                <?php endif; ?>
                                <?php if ($completionDate !== '' && $completionDate !== '0000-00-00'): ?>
                                    <?php try { $formattedCompletion = (new DateTimeImmutable($completionDate))->format('F Y'); } catch (Exception) { $formattedCompletion = ''; } ?>
                                    <?php if ($formattedCompletion !== ''): ?>
                                        <div><dt>Completed</dt><dd><?= h($formattedCompletion) ?></dd></div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </dl>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Project pages">
                    <?php if ($currentPage > 1): ?>
                        <a class="pagination__link" href="<?= h(url('projects.php?' . http_build_query(array_filter(['page' => $currentPage - 1, 'category' => $selectedCategory])))) ?>">Previous</a>
                    <?php endif; ?>
                    <span class="pagination__status">Page <?= h($currentPage) ?> of <?= h($totalPages) ?></span>
                    <?php if ($currentPage < $totalPages): ?>
                        <a class="pagination__link" href="<?= h(url('projects.php?' . http_build_query(array_filter(['page' => $currentPage + 1, 'category' => $selectedCategory])))) ?>">Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<section class="portfolio-cta">
    <div class="container portfolio-cta__inner">
        <div>
            <p class="eyebrow">Planning your next build?</p>
            <h2>Let’s talk about your project.</h2>
            <p>Tell us what you’re planning and the work you need support with.</p>
        </div>
        <a class="button button--primary button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
