<?php
declare(strict_types=1);

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Service.php';
require_once __DIR__ . '/classes/Project.php';
require_once __DIR__ . '/includes/functions.php';

$services = [];
$projects = [];
$databaseUnavailable = false;

try {
    $connection = Database::getInstance()->getConnection();
    $services = Service::getPublished($connection, 8);
    $projects = Project::getPublished($connection, 3);
} catch (RuntimeException $exception) {
    error_log('Homepage content could not be loaded: ' . $exception->getMessage());
    $databaseUnavailable = true;
}

$projectImageUrl = static function (?string $path): ?string {
    if ($path === null || trim($path) === '') {
        return null;
    }

    $normalizedPath = ltrim(str_replace('\\', '/', trim($path)), '/');
    if (
        str_contains($normalizedPath, "\0")
        || preg_match('#(?:^|/)\.\.?(?:/|$)#', $normalizedPath) === 1
        || preg_match(
            '#\A(?:assets/)?uploads/projects/[A-Za-z0-9][A-Za-z0-9._/-]*\.(?:jpe?g|png|webp|gif)\z#iD',
            $normalizedPath
        ) !== 1
    ) {
        return null;
    }

    $assetPath = str_starts_with($normalizedPath, 'assets/') ? $normalizedPath : 'assets/' . $normalizedPath;
    $filePath = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $assetPath);

    return is_file($filePath) ? url($assetPath) : null;
};
$companyName = site_setting('company_name', APP_NAME);
$companyTagline = site_setting('company_tagline', APP_TAGLINE);
$companyPhone = site_setting('company_phone', COMPANY_PHONE);
$companyWhatsapp = site_setting('company_whatsapp', COMPANY_WHATSAPP);
$companyLocation = site_setting('company_location', COMPANY_LOCATION);
$whatsappNumber = preg_replace('/\D+/', '', $companyWhatsapp) ?? '';

$metaOptions = [
    'title' => 'Home',
    'description' => 'Zetu Build Solutions delivers building construction, structural works, renovations and finishing services in Gatundu, Kiambu County, Kenya.',
];
require __DIR__ . '/includes/header.php';
?>

<section class="home-hero" aria-labelledby="home-hero-title">
    <div class="home-hero__image" aria-hidden="true">
        <img src="<?= h(asset_url('images/hero/construction-site.jpg')) ?>" alt="" fetchpriority="high">
    </div>
    <div class="home-hero__shade" aria-hidden="true"></div>
    <div class="container home-hero__content">
        <p class="home-hero__eyebrow">
            <span><?= h($companyName) ?></span>
            <span class="home-hero__separator" aria-hidden="true">·</span>
            <span><?= h($companyLocation) ?></span>
        </p>
        <h1 class="home-hero__title" id="home-hero-title">
            Building Your Vision.<br>
            <span>Creating Lasting Value.</span>
        </h1>
        <p class="home-hero__intro">
            From foundations and structural works to finishing and renovations, ZBS brings a
            practical, integrity-led approach to building across Gatundu and the surrounding area.
        </p>
        <div class="home-hero__actions">
            <a class="button button--primary button--large" href="<?= h(url('services.php')) ?>">Explore Our Services</a>
            <a class="button button--outline-light button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
        </div>
        <div class="home-hero__signature">
            <span class="home-hero__signature-line" aria-hidden="true"></span>
            <span><?= h($companyTagline) ?></span>
        </div>
    </div>
    <a class="home-hero__scroll" href="#company-introduction" aria-label="Scroll to company introduction">
        <span aria-hidden="true"></span>
    </a>
</section>

<?php if ($databaseUnavailable): ?>
    <div class="container home-data-notice" role="status">
        Some live website information is temporarily unavailable. Please call us for assistance.
    </div>
<?php endif; ?>

<section class="section home-intro" id="company-introduction" aria-labelledby="intro-title">
    <div class="container home-intro__layout">
        <div class="home-intro__lead">
            <p class="eyebrow">Grounded in integrity</p>
            <h2 class="section-heading__title" id="intro-title">A considered approach to every build.</h2>
            <p class="home-intro__statement">
                Good construction starts with listening, clear communication and care in the work.
            </p>
        </div>
        <div class="home-intro__copy">
            <p>
                Zetu Build Solutions is a construction company based in Gatundu, Kiambu County.
                We work across building construction, structural works, renovations and finishing,
                with a commitment to quality, integrity and professionalism.
            </p>
            <p>
                We aim to make every stage straightforward: understand the brief, agree on the work,
                and carry it out with attention to detail and respect for the people who depend on it.
            </p>
            <a class="text-link" href="<?= h(url('about.php')) ?>">
                Get to know ZBS <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>
</section>

<section class="section section-soft home-services" id="services" aria-labelledby="services-title">
    <div class="container">
        <div class="section-heading home-section-heading">
            <div>
                <p class="eyebrow">What we do</p>
                <h2 class="section-heading__title" id="services-title">Construction services, thoughtfully delivered.</h2>
            </div>
            <p class="section-heading__text">
                From the structure to the final finish, explore the services ZBS offers for your project.
            </p>
        </div>

        <?php if ($services !== []): ?>
            <div class="home-services__grid">
                <?php foreach ($services as $index => $service): ?>
                    <article class="service-card">
                        <div class="service-card__topline">
                            <span class="service-card__number"><?= h(sprintf('%02d', $index + 1)) ?></span>
                            <span class="service-card__rule" aria-hidden="true"></span>
                        </div>
                        <h3 class="service-card__title"><?= h((string) $service['name']) ?></h3>
                        <p class="service-card__summary"><?= h((string) $service['summary']) ?></p>
                        <a class="service-card__link" href="<?= h(url('services.php')) ?>">
                            Explore service <span aria-hidden="true">→</span>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="home-empty-state">
                <h3><?= $databaseUnavailable ? 'Services are temporarily unavailable' : 'Our service details are being prepared' ?></h3>
                <p>
                    <?= $databaseUnavailable
                        ? 'Please contact our team to discuss the work you have in mind.'
                        : 'Contact our team to discuss your construction needs.' ?>
                </p>
                <a class="text-link" href="<?= h(url('contact.php')) ?>">Talk to our team <span aria-hidden="true">→</span></a>
            </div>
        <?php endif; ?>

        <div class="home-section-action">
            <a class="button button--outline" href="<?= h(url('services.php')) ?>">View all services</a>
        </div>
    </div>
</section>

<section class="section home-values" aria-labelledby="values-title">
    <div class="container">
        <div class="section-heading section-heading--center home-values__heading">
            <p class="eyebrow">The ZBS difference</p>
            <h2 class="section-heading__title" id="values-title">A better build begins with the right principles.</h2>
            <p class="section-heading__text">
                The standards we bring to the work are rooted in how we communicate, plan and follow through.
            </p>
        </div>
        <ul class="home-values__grid">
            <li class="value-card">
                <span class="value-card__index">01</span>
                <h3>Quality workmanship</h3>
                <p>Careful execution and attention to detail, from the early work to the final finish.</p>
            </li>
            <li class="value-card">
                <span class="value-card__index">02</span>
                <h3>Professional commitment</h3>
                <p>Respect for the agreed scope, clear coordination and accountability throughout the work.</p>
            </li>
            <li class="value-card">
                <span class="value-card__index">03</span>
                <h3>Integrity and transparency</h3>
                <p>Honest conversations and straightforward communication at every stage.</p>
            </li>
            <li class="value-card">
                <span class="value-card__index">04</span>
                <h3>Reliable service</h3>
                <p>Dependable follow-through and practical communication as your project progresses.</p>
            </li>
            <li class="value-card">
                <span class="value-card__index">05</span>
                <h3>Customer satisfaction</h3>
                <p>Listening closely and shaping the work around each client's needs and priorities.</p>
            </li>
        </ul>
    </div>
</section>

<section class="section section-soft home-projects" id="projects" aria-labelledby="projects-title">
    <div class="container">
        <div class="section-heading home-section-heading">
            <div>
                <p class="eyebrow">Our work</p>
                <h2 class="section-heading__title" id="projects-title">Project highlights.</h2>
            </div>
            <p class="section-heading__text">
                Published projects from the ZBS portfolio. Each feature is shown only when it has been published.
            </p>
        </div>

        <?php if ($projects !== []): ?>
            <div class="home-projects__grid">
                <?php foreach ($projects as $project): ?>
                    <?php $imageUrl = $projectImageUrl(isset($project['cover_image_path']) ? (string) $project['cover_image_path'] : null); ?>
                    <article class="project-card">
                        <div class="project-card__media" aria-hidden="true">
                            <?php if ($imageUrl !== null): ?>
                                <img src="<?= h($imageUrl) ?>" alt="" loading="lazy">
                            <?php else: ?>
                                <span class="project-card__placeholder" aria-hidden="true">
                                    <span class="project-card__placeholder-mark">ZBS</span>
                                </span>
                            <?php endif; ?>
                            <span class="project-card__arrow" aria-hidden="true">↗</span>
                        </div>
                        <div class="project-card__body">
                            <div class="project-card__meta">
                                <?php if (!empty($project['location'])): ?>
                                    <span><?= h((string) $project['location']) ?></span>
                                <?php else: ?>
                                    <span>Project highlight</span>
                                <?php endif; ?>
                                <?php if (!empty($project['completed_on'])): ?>
                                    <span><?= h(date('Y', strtotime((string) $project['completed_on']))) ?></span>
                                <?php endif; ?>
                            </div>
                            <h3 class="project-card__title">
                                <a href="<?= h(url('project-details.php?slug=' . rawurlencode((string) $project['slug']))) ?>">
                                    <?= h((string) $project['title']) ?>
                                </a>
                            </h3>
                            <p><?= h((string) $project['summary']) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="home-section-action">
                <a class="button button--outline" href="<?= h(url('projects.php')) ?>">Explore projects</a>
            </div>
        <?php else: ?>
            <div class="home-empty-state home-empty-state--projects">
                <span class="home-empty-state__mark" aria-hidden="true">ZBS</span>
                <div>
                    <h3><?= $databaseUnavailable ? 'Project highlights are temporarily unavailable' : 'Project highlights are coming soon' ?></h3>
                    <p>
                        <?= $databaseUnavailable
                            ? 'Please contact us directly to discuss your project.'
                            : 'We will share project details here as work is published. In the meantime, tell us what you are planning.' ?>
                    </p>
                </div>
                <a class="button button--secondary" href="<?= h(url('request-quote.php')) ?>">Discuss your project</a>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="home-cta" aria-labelledby="home-cta-title">
    <div class="container home-cta__inner">
        <div>
            <p class="eyebrow">Let's build with purpose</p>
            <h2 id="home-cta-title">Have a project in mind?</h2>
            <p>Share what you are planning and our team will be glad to discuss the next steps.</p>
        </div>
        <a class="button button--primary button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
    </div>
</section>

<section class="section home-contact" id="contact" aria-labelledby="contact-title">
    <div class="container home-contact__layout">
        <div class="home-contact__intro">
            <p class="eyebrow">Get in touch</p>
            <h2 class="section-heading__title" id="contact-title">Let’s talk about your build.</h2>
            <p>
                Whether you are planning a new build, renovation or a specific stage of construction,
                contact ZBS to start a conversation.
            </p>
            <a class="text-link" href="<?= h(url('contact.php')) ?>">Visit our contact page <span aria-hidden="true">→</span></a>
        </div>
        <div class="home-contact__details">
            <a class="contact-detail" href="tel:<?= h(preg_replace('/[^+0-9]/', '', $companyPhone) ?? '') ?>">
                <span class="contact-detail__label">Call us</span>
                <span class="contact-detail__value"><?= h($companyPhone) ?></span>
                <span class="contact-detail__hint">Speak with our team</span>
            </a>
            <a class="contact-detail" href="https://wa.me/<?= h($whatsappNumber) ?>">
                <span class="contact-detail__label">WhatsApp</span>
                <span class="contact-detail__value">Message ZBS</span>
                <span class="contact-detail__hint">Chat with us directly</span>
            </a>
            <a
                class="contact-detail"
                href="https://www.google.com/maps/search/?api=1&amp;query=<?= h(rawurlencode($companyLocation)) ?>"
                target="_blank"
                rel="noopener noreferrer"
            >
                <span class="contact-detail__label">Our location</span>
                <span class="contact-detail__value"><?= h($companyLocation) ?></span>
                <span class="contact-detail__hint">View area on map <span aria-hidden="true">↗</span></span>
            </a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>