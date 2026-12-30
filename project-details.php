<?php
$requestedSlug = $_GET['slug'] ?? '';
$requestedSlug = is_string($requestedSlug)
    && preg_match('/^[a-z0-9][a-z0-9-]{0,199}$/', $requestedSlug) === 1
        ? $requestedSlug
        : '';

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Project.php';
require_once __DIR__ . '/includes/functions.php';

$project = null;
$projectImages = [];
$databaseUnavailable = false;

if ($requestedSlug !== '') {
    try {
        $connection = Database::getInstance()->getConnection();
        $project = Project::findPublishedBySlug($connection, $requestedSlug);
        if ($project !== null) {
            $projectImages = Project::getPublishedImages($connection, (int) $project['id']);
        }
    } catch (RuntimeException $exception) {
        error_log('Project detail content could not be loaded: ' . $exception->getMessage());
        $databaseUnavailable = true;
    }
}

$metaOptions = [
    'title' => $project !== null ? (string) $project['title'] : 'Project Details',
    'description' => $project !== null
        ? (string) (($project['description'] ?? '') !== '' ? $project['description'] : $project['summary'])
        : 'View published project details from Zetu Build Solutions.',
];

if ($databaseUnavailable) {
    http_response_code(503);
} elseif ($project === null) {
    http_response_code(404);
}

require __DIR__ . '/includes/header.php';
?>

<?php if ($databaseUnavailable): ?>
    <section class="section">
        <div class="container-narrow content-empty-state" role="status">
            <p class="eyebrow">Project portfolio</p>
            <h1>Project details are temporarily unavailable.</h1>
            <p>Please return to the project portfolio later or contact ZBS with your enquiry.</p>
            <a class="button button--primary" href="<?= h(url('projects.php')) ?>">Back to projects</a>
        </div>
    </section>
<?php elseif ($project === null): ?>
    <section class="section">
        <div class="container-narrow content-empty-state">
            <p class="eyebrow">Project portfolio</p>
            <h1>Project not found.</h1>
            <p>This project may not be published or may no longer be available.</p>
            <a class="button button--primary" href="<?= h(url('projects.php')) ?>">Back to projects</a>
        </div>
    </section>
<?php else: ?>
    <?php
    $validProjectImages = [];
    foreach ($projectImages as $image) {
        $path = is_string($image['image_path'] ?? null) ? local_asset_path($image['image_path']) : null;
        if ($path !== null) {
            $validProjectImages[] = [
                'path' => $path,
                'alt' => trim((string) ($image['alt_text'] ?? '')) ?: 'Construction work for ' . (string) $project['title'],
                'caption' => trim((string) ($image['caption'] ?? '')),
            ];
        }
    }

    if ($validProjectImages === [] && is_string($project['cover_image_path'] ?? null)) {
        $coverPath = local_asset_path($project['cover_image_path']);
        if ($coverPath !== null) {
            $validProjectImages[] = [
                'path' => $coverPath,
                'alt' => 'Construction work for ' . (string) $project['title'],
                'caption' => '',
            ];
        }
    }

    $completionDate = is_string($project['completed_on'] ?? null)
        ? trim($project['completed_on'])
        : '';
    $projectDescription = trim((string) ($project['description'] ?? ''));
    $projectDescription = $projectDescription !== '' ? $projectDescription : (string) $project['summary'];
    ?>
    <section class="project-detail-hero" aria-labelledby="project-detail-title">
        <div class="container project-detail-hero__inner">
            <nav class="breadcrumbs" aria-label="Breadcrumb">
                <ol>
                    <li><a href="<?= h(url('index.php')) ?>">Home</a></li>
                    <li><a href="<?= h(url('projects.php')) ?>">Projects</a></li>
                    <li aria-current="page"><?= h((string) $project['title']) ?></li>
                </ol>
            </nav>
            <p class="eyebrow"><?= h((string) ($project['category_name'] ?? 'Category not specified')) ?></p>
            <h1 id="project-detail-title"><?= h((string) $project['title']) ?></h1>
            <p><?= h((string) $project['summary']) ?></p>
        </div>
    </section>

    <section class="section project-detail-section">
        <div class="container project-detail-layout">
            <div class="project-detail-copy">
                <p class="eyebrow">Project overview</p>
                <h2>About this project</h2>
                <p><?= nl2br(h($projectDescription)) ?></p>
                <?php if ($completionDate !== '' && $completionDate !== '0000-00-00'): ?>
                    <?php try { $formattedCompletion = (new DateTimeImmutable($completionDate))->format('F Y'); } catch (Exception) { $formattedCompletion = ''; } ?>
                    <?php if ($formattedCompletion !== ''): ?>
                        <p class="project-detail-completion"><strong>Completed:</strong> <?= h($formattedCompletion) ?></p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
            <aside class="project-detail-facts" aria-label="Project information">
                <dl>
                    <div><dt>Category</dt><dd><?= h((string) ($project['category_name'] ?? 'Category not specified')) ?></dd></div>
                    <?php if (is_string($project['location'] ?? null) && trim($project['location']) !== ''): ?>
                        <div><dt>Location</dt><dd><?= h($project['location']) ?></dd></div>
                    <?php endif; ?>
                    <?php if ($completionDate !== '' && $completionDate !== '0000-00-00' && isset($formattedCompletion) && $formattedCompletion !== ''): ?>
                        <div><dt>Completed</dt><dd><?= h($formattedCompletion) ?></dd></div>
                    <?php endif; ?>
                </dl>
            </aside>
        </div>
    </section>

    <section class="section section-soft project-detail-gallery" aria-labelledby="project-images-title">
        <div class="container">
            <div class="section-heading">
                <p class="eyebrow">Project photographs</p>
                <h2 class="section-heading__title" id="project-images-title">Work in focus.</h2>
            </div>
            <?php if ($validProjectImages !== []): ?>
                <div class="project-image-grid">
                    <?php foreach ($validProjectImages as $image): ?>
                        <figure class="project-image">
                            <img src="<?= h(asset_url($image['path'])) ?>" alt="<?= h($image['alt']) ?>" loading="lazy" decoding="async">
                            <?php if ($image['caption'] !== ''): ?>
                                <figcaption><?= h($image['caption']) ?></figcaption>
                            <?php endif; ?>
                        </figure>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="content-empty-state">
                    <h3>Project photographs are not available.</h3>
                    <p>The published project information is available above.</p>
                </div>
            <?php endif; ?>
        </div>
    </section>
<?php endif; ?>

<section class="portfolio-cta">
    <div class="container portfolio-cta__inner">
        <div>
            <p class="eyebrow">Building With Integrity</p>
            <h2>Discuss a project with ZBS.</h2>
            <p>Tell us about the construction work you need support with.</p>
        </div>
        <a class="button button--primary button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
