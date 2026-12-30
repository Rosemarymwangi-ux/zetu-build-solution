<?php
$requestedPage = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$currentPage = is_int($requestedPage) && $requestedPage > 0 ? $requestedPage : 1;
$metaOptions = [
    'title' => 'Customer Feedback',
    'description' => 'Read customer feedback published by Zetu Build Solutions.',
];

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Testimonial.php';
require_once __DIR__ . '/includes/functions.php';

$testimonials = [];
$testimonialCount = 0;
$databaseUnavailable = false;
$perPage = 12;
$totalPages = 1;

try {
    $connection = Database::getInstance()->getConnection();
    $testimonialCount = Testimonial::countPublished($connection);
    $totalPages = max(1, (int) ceil($testimonialCount / $perPage));
    $currentPage = min($currentPage, $totalPages);
    $testimonials = Testimonial::getPublished($connection, $perPage, ($currentPage - 1) * $perPage);
} catch (RuntimeException $exception) {
    error_log('Testimonials could not be loaded: ' . $exception->getMessage());
    $databaseUnavailable = true;
}

require __DIR__ . '/includes/header.php';
?>

<section class="home-hero testimonials-hero" aria-labelledby="testimonials-hero-title">
    <?php $heroImage = local_asset_path('images/hero/construction-site.jpg'); ?>
    <?php if ($heroImage !== null): ?>
        <div class="home-hero__image" aria-hidden="true">
            <img src="<?= h(asset_url($heroImage)) ?>" alt="" fetchpriority="high">
        </div>
    <?php endif; ?>
    <div class="home-hero__shade" aria-hidden="true"></div>
    <div class="container home-hero__content">
        <p class="home-hero__eyebrow"><span>Customer feedback</span><span class="home-hero__separator" aria-hidden="true">·</span><span>Zetu Build Solutions</span></p>
        <h1 class="home-hero__title" id="testimonials-hero-title">A good working relationship <span>matters.</span></h1>
        <p class="home-hero__intro">
            We share customer feedback here only after it has been approved for publication.
        </p>
    </div>
</section>

<section class="section testimonials-section" aria-labelledby="testimonials-title">
    <div class="container">
        <div class="section-heading section-heading--center">
            <p class="eyebrow">What customers say</p>
            <h2 class="section-heading__title" id="testimonials-title">Feedback from our customers.</h2>
        </div>

        <?php if ($databaseUnavailable): ?>
            <div class="content-empty-state" role="status">
                <h3>Customer feedback is temporarily unavailable.</h3>
                <p>Please check back later.</p>
            </div>
        <?php elseif ($testimonials === []): ?>
            <div class="content-empty-state" role="status">
                <span class="content-empty-state__mark" aria-hidden="true">ZBS</span>
                <h3>Customer feedback will appear here when available.</h3>
                <p>
                    We have not published any testimonials yet. This space will be updated
                    when customer feedback is available and approved for sharing.
                </p>
            </div>
        <?php else: ?>
            <div class="testimonial-grid">
                <?php foreach ($testimonials as $testimonial): ?>
                    <?php
                    $rating = filter_var($testimonial['rating'] ?? null, FILTER_VALIDATE_INT);
                    $rating = $rating !== false && $rating >= 1 && $rating <= 5 ? $rating : null;
                    $customerName = is_string($testimonial['customer_name'] ?? null)
                        ? trim($testimonial['customer_name'])
                        : '';
                    $roleOrCompany = is_string($testimonial['role_or_company'] ?? null)
                        ? trim($testimonial['role_or_company'])
                        : '';
                    $createdAt = is_string($testimonial['created_at'] ?? null)
                        ? trim($testimonial['created_at'])
                        : '';
                    ?>
                    <article class="testimonial-card">
                        <div class="testimonial-card__topline">
                            <span class="testimonial-card__mark" aria-hidden="true">“</span>
                            <?php if ($rating !== null): ?>
                                <span class="testimonial-card__rating" aria-label="<?= h($rating) ?> out of 5">
                                    <?php for ($star = 1; $star <= 5; $star++): ?>
                                        <span aria-hidden="true"><?= $star <= $rating ? '&#9733;' : '&#9734;' ?></span>
                                    <?php endfor; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <blockquote><?= nl2br(h((string) $testimonial['quote'])) ?></blockquote>
                        <?php if ($customerName !== '' || $roleOrCompany !== ''): ?>
                            <div class="testimonial-card__author">
                                <?php if ($customerName !== ''): ?><strong><?= h($customerName) ?></strong><?php endif; ?>
                                <?php if ($roleOrCompany !== ''): ?><span><?= h($roleOrCompany) ?></span><?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($createdAt !== ''): ?>
                            <?php try { $sharedDate = (new DateTimeImmutable($createdAt))->format('F Y'); } catch (Exception) { $sharedDate = ''; } ?>
                            <?php if ($sharedDate !== ''): ?>
                                <p class="testimonial-card__date">Added <?= h($sharedDate) ?></p>
                            <?php endif; ?>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Testimonial pages">
                    <?php if ($currentPage > 1): ?>
                        <a class="pagination__link" href="<?= h(url('testimonials.php?page=' . ($currentPage - 1))) ?>">Previous</a>
                    <?php endif; ?>
                    <span class="pagination__status">Page <?= h($currentPage) ?> of <?= h($totalPages) ?></span>
                    <?php if ($currentPage < $totalPages): ?>
                        <a class="pagination__link" href="<?= h(url('testimonials.php?page=' . ($currentPage + 1))) ?>">Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<section class="portfolio-cta">
    <div class="container portfolio-cta__inner">
        <div>
            <p class="eyebrow">Building With Integrity</p>
            <h2>Start a conversation with ZBS.</h2>
            <p>Tell us what you’re planning and we’ll discuss the work with you.</p>
        </div>
        <a class="button button--primary button--large" href="<?= h(url('contact.php')) ?>">Contact ZBS</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
