<?php
$requestedServiceSlug = $_GET['service'] ?? '';
$requestedServiceSlug = is_string($requestedServiceSlug)
    && preg_match('/^[a-z0-9][a-z0-9-]{0,169}$/', $requestedServiceSlug) === 1
        ? $requestedServiceSlug
        : '';

$metaOptions = [
    'title' => 'Request a Quote',
    'description' => 'Tell Zetu Build Solutions about your construction project and request a quotation.',
];

require_once __DIR__ . '/classes/Database.php';
require_once __DIR__ . '/classes/Service.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash-messages.php';
require_once __DIR__ . '/includes/form-helpers.php';

start_secure_session();
$oldQuote = form_take_values('_old_quote');
$flashMessages = render_flash_messages();
$csrfField = csrf_field();

$services = [];
$databaseUnavailable = false;
try {
    $connection = Database::getInstance()->getConnection();
    $services = Service::getPublished($connection, 50);
} catch (RuntimeException $exception) {
    error_log('Quote request services could not be loaded: ' . $exception->getMessage());
    $databaseUnavailable = true;
}

$selectedServiceId = is_string($oldQuote['service_id'] ?? null) ? $oldQuote['service_id'] : '';
if ($selectedServiceId === '' && $requestedServiceSlug !== '') {
    foreach ($services as $service) {
        if (isset($service['slug']) && $service['slug'] === $requestedServiceSlug) {
            $selectedServiceId = (string) $service['id'];
            break;
        }
    }
}

$minimumStartDate = (new DateTimeImmutable('today'))->format('Y-m-d');

require __DIR__ . '/includes/header.php';
?>

<section class="home-hero quote-hero" aria-labelledby="quote-hero-title">
    <?php $heroImage = local_asset_path('images/hero/construction-site.jpg'); ?>
    <?php if ($heroImage !== null): ?>
        <div class="home-hero__image" aria-hidden="true">
            <img src="<?= h(asset_url($heroImage)) ?>" alt="" fetchpriority="high">
        </div>
    <?php endif; ?>
    <div class="home-hero__shade" aria-hidden="true"></div>
    <div class="container home-hero__content">
        <p class="home-hero__eyebrow"><span>Request a Quote</span><span class="home-hero__separator" aria-hidden="true">·</span><span>Zetu Build Solutions</span></p>
        <h1 class="home-hero__title" id="quote-hero-title">Tell us about <span>your project.</span></h1>
        <p class="home-hero__intro">
            Share a few details about the work you need. We’ll review your request and follow up to discuss the scope.
        </p>
    </div>
</section>

<section class="section quote-section" aria-labelledby="quote-form-title">
    <div class="container quote-layout">
        <aside class="quote-aside">
            <p class="eyebrow">Help us understand your plans</p>
            <h2>Project details make a useful starting point.</h2>
            <p>
                Let us know where the project is, what kind of work you’re planning and any
                requirements we should consider. You can leave the budget and preferred start
                date blank if they are not yet known.
            </p>
            <div class="quote-aside__note">
                <strong>What happens next?</strong>
                <p>Our team will review your request and may contact you to clarify the work.</p>
                <p>Submitting this form does not provide an automatic price or promise a start date.</p>
            </div>
            <a class="text-link" href="<?= h(url('contact.php')) ?>">Have a different enquiry? Contact us <span aria-hidden="true">→</span></a>
        </aside>

        <div class="form-panel quote-form-panel" id="quote-form">
            <div class="form-panel__heading">
                <p class="eyebrow">Project enquiry</p>
                <h2 id="quote-form-title">Request a quotation</h2>
                <p>Fields marked <span aria-hidden="true">*</span> are required.</p>
            </div>
            <div class="flash-messages" aria-live="polite"><?= $flashMessages ?></div>

            <?php if ($databaseUnavailable): ?>
                <div class="services-message" role="status">
                    <h3>Our service list is temporarily unavailable.</h3>
                    <p>Please contact ZBS directly to discuss a project.</p>
                    <a class="button button--primary" href="<?= h(url('contact.php')) ?>">Contact ZBS</a>
                </div>
            <?php elseif ($services === []): ?>
                <div class="services-message" role="status">
                    <h3>Quote requests are temporarily unavailable.</h3>
                    <p>Contact ZBS directly to discuss your construction requirements.</p>
                    <a class="button button--primary" href="<?= h(url('contact.php')) ?>">Contact ZBS</a>
                </div>
            <?php else: ?>
                <form class="site-form" action="<?= h(url('actions/quote-submit.php')) ?>" method="post">
                    <?= $csrfField ?>
                    <div class="form-honeypot" aria-hidden="true">
                        <label for="quote-website">Leave this field empty</label>
                        <input id="quote-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                    </div>

                    <div class="form-field">
                        <label for="quote-name">Full name <span aria-hidden="true">*</span></label>
                        <input id="quote-name" name="name" type="text" maxlength="150" autocomplete="name" required value="<?= h($oldQuote['name'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="quote-email">Email address <span aria-hidden="true">*</span></label>
                        <input id="quote-email" name="email" type="email" maxlength="190" autocomplete="email" required value="<?= h($oldQuote['email'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="quote-phone">Phone number <span aria-hidden="true">*</span></label>
                        <input id="quote-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" required value="<?= h($oldQuote['phone'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="quote-location">Project location <span aria-hidden="true">*</span></label>
                        <input id="quote-location" name="project_location" type="text" maxlength="180" required value="<?= h($oldQuote['project_location'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="quote-service">Service required <span aria-hidden="true">*</span></label>
                        <select id="quote-service" name="service_id" required>
                            <option value="">Choose a service</option>
                            <?php foreach ($services as $service): ?>
                                <option value="<?= h((string) $service['id']) ?>"<?= $selectedServiceId === (string) $service['id'] ? ' selected' : '' ?>>
                                    <?= h((string) $service['name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="quote-project-type">Project type <span aria-hidden="true">*</span></label>
                        <input id="quote-project-type" name="project_type" type="text" maxlength="150" required placeholder="For example, new build or renovation" value="<?= h($oldQuote['project_type'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="quote-budget">Estimated budget <span class="form-field__optional">(optional)</span></label>
                        <input id="quote-budget" name="budget" type="number" min="0" max="99999999999.99" step="0.01" value="<?= h($oldQuote['budget'] ?? '') ?>">
                    </div>
                    <div class="form-field">
                        <label for="quote-start-date">Preferred start date <span class="form-field__optional">(optional)</span></label>
                        <input id="quote-start-date" name="preferred_start_date" type="date" min="<?= h($minimumStartDate) ?>" value="<?= h($oldQuote['preferred_start_date'] ?? '') ?>">
                    </div>
                    <div class="form-field form-field--full">
                        <label for="quote-description">Project description <span aria-hidden="true">*</span></label>
                        <textarea id="quote-description" name="project_description" rows="6" maxlength="5000" required><?= h($oldQuote['project_description'] ?? '') ?></textarea>
                    </div>
                    <div class="form-field form-field--full">
                        <label for="quote-requirements">Additional requirements <span class="form-field__optional">(optional)</span></label>
                        <textarea id="quote-requirements" name="additional_requirements" rows="4" maxlength="3000"><?= h($oldQuote['additional_requirements'] ?? '') ?></textarea>
                    </div>
                    <div class="form-field form-field--full site-form__actions">
                        <button class="button button--primary button--large" type="submit">Send quote request</button>
                        <p>We’ll review your information and follow up to discuss the project.</p>
                    </div>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
