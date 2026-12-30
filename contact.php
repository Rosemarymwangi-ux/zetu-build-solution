<?php
require_once __DIR__ . '/includes/functions.php';

$contactPhone = site_setting('company_phone', COMPANY_PHONE);
$contactWhatsapp = preg_replace('/\D+/', '', site_setting('company_whatsapp', COMPANY_WHATSAPP)) ?? '';
$contactLocation = site_setting('company_address', site_setting('company_location', COMPANY_LOCATION));
$metaOptions = [
    'title' => 'Contact ZBS',
    'description' => 'Contact Zetu Build Solutions in Gatundu, Kiambu County, about construction services and project enquiries.',
];
$pageScripts = ['js/contact.js'];

require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/flash-messages.php';
require_once __DIR__ . '/includes/form-helpers.php';

start_secure_session();
$oldContact = form_take_values('_old_contact');
$flashMessages = render_flash_messages();
$csrfField = csrf_field();

require __DIR__ . '/includes/header.php';
?>

<section class="home-hero contact-hero" aria-labelledby="contact-hero-title">
    <?php $heroImage = local_asset_path('images/hero/construction-site.jpg'); ?>
    <?php if ($heroImage !== null): ?>
        <div class="home-hero__image" aria-hidden="true">
            <img src="<?= h(asset_url($heroImage)) ?>" alt="" fetchpriority="high">
        </div>
    <?php endif; ?>
    <div class="home-hero__shade" aria-hidden="true"></div>
    <div class="container home-hero__content">
        <p class="home-hero__eyebrow"><span>Contact ZBS</span><span class="home-hero__separator" aria-hidden="true">·</span><span><?= h($contactLocation) ?></span></p>
        <h1 class="home-hero__title" id="contact-hero-title">Let’s talk about <span>what you’re building.</span></h1>
        <p class="home-hero__intro">
            Get in touch with Zetu Build Solutions to discuss your construction needs or project enquiry.
        </p>
        <div class="home-hero__actions">
            <a class="button button--primary button--large" href="#contact-form">Send an enquiry</a>
            <a class="button button--outline-light button--large" href="https://wa.me/<?= h($contactWhatsapp) ?>">Message us on WhatsApp</a>
        </div>
    </div>
</section>

<section class="section contact-page-section" aria-labelledby="contact-details-title">
    <div class="container contact-page-layout">
        <div class="contact-page-details">
            <p class="eyebrow">Get in touch</p>
            <h2 class="section-heading__title" id="contact-details-title">We’re ready to hear from you.</h2>
            <p class="contact-page-intro">
                Tell us a little about the work you have in mind. We’ll review your enquiry and
                follow up using the contact details you provide.
            </p>

            <div class="contact-information">
                <article class="contact-information__item">
                    <span class="contact-information__icon" aria-hidden="true">01</span>
                    <div>
                        <h3>Call us</h3>
                        <a href="tel:<?= h(preg_replace('/[^+0-9]/', '', $contactPhone) ?? '') ?>"><?= h($contactPhone) ?></a>
                    </div>
                </article>
                <article class="contact-information__item">
                    <span class="contact-information__icon" aria-hidden="true">02</span>
                    <div>
                        <h3>WhatsApp</h3>
                        <a href="https://wa.me/<?= h($contactWhatsapp) ?>">Chat with ZBS</a>
                    </div>
                </article>
                <article class="contact-information__item">
                    <span class="contact-information__icon" aria-hidden="true">03</span>
                    <div>
                        <h3>Location</h3>
                        <p><?= h($contactLocation) ?></p>
                    </div>
                </article>
            </div>

            <div class="contact-page-whatsapp">
                <p class="eyebrow">Prefer a direct message?</p>
                <p>Start a WhatsApp conversation with our team.</p>
                <a class="button button--secondary" href="https://wa.me/<?= h($contactWhatsapp) ?>?text=Hello%20ZBS%2C%20I%20would%20like%20to%20make%20a%20construction%20enquiry.">
                    Message us on WhatsApp <span aria-hidden="true">→</span>
                </a>
            </div>
        </div>

        <div class="form-panel" id="contact-form">
            <div class="form-panel__heading">
                <p class="eyebrow">Send a message</p>
                <h2>Contact form</h2>
                <p>Fields marked <span aria-hidden="true">*</span> are required.</p>
            </div>
            <div class="flash-messages" aria-live="polite"><?= $flashMessages ?></div>
            <form class="site-form" action="<?= h(url('actions/contact-submit.php')) ?>" method="post">
                <?= $csrfField ?>
                <div class="form-honeypot" aria-hidden="true">
                    <label for="contact-website">Leave this field empty</label>
                    <input id="contact-website" type="text" name="website" value="" tabindex="-1" autocomplete="off">
                </div>

                <div class="form-field">
                    <label for="contact-name">Full name <span aria-hidden="true">*</span></label>
                    <input id="contact-name" name="name" type="text" maxlength="150" autocomplete="name" required value="<?= h($oldContact['name'] ?? '') ?>">
                </div>
                <div class="form-field">
                    <label for="contact-email">Email address <span aria-hidden="true">*</span></label>
                    <input id="contact-email" name="email" type="email" maxlength="190" autocomplete="email" required value="<?= h($oldContact['email'] ?? '') ?>">
                </div>
                <div class="form-field">
                    <label for="contact-phone">Telephone</label>
                    <input id="contact-phone" name="phone" type="tel" maxlength="40" autocomplete="tel" value="<?= h($oldContact['phone'] ?? '') ?>">
                </div>
                <div class="form-field">
                    <label for="contact-subject">Subject <span aria-hidden="true">*</span></label>
                    <input id="contact-subject" name="subject" type="text" maxlength="200" required value="<?= h($oldContact['subject'] ?? '') ?>">
                </div>
                <div class="form-field form-field--full">
                    <label for="contact-message">Message <span aria-hidden="true">*</span></label>
                    <textarea id="contact-message" name="message" rows="6" maxlength="5000" required><?= h($oldContact['message'] ?? '') ?></textarea>
                </div>
                <div class="form-field form-field--full site-form__actions">
                    <button class="button button--primary button--large" type="submit">Send enquiry</button>
                    <p>Your details will be used to respond to this enquiry.</p>
                </div>
            </form>
        </div>
    </div>
</section>

<section class="section section-soft contact-map-section" aria-labelledby="contact-map-title">
    <div class="container">
        <div class="section-heading">
            <p class="eyebrow">Find us</p>
            <h2 class="section-heading__title" id="contact-map-title">Based in Gatundu, Kiambu County.</h2>
            <p class="section-heading__text">
                The map shows the Gatundu area. Please contact ZBS to confirm a specific meeting location.
            </p>
        </div>
        <div
            class="contact-map contact-map--deferred"
            data-map-embed
            data-map-url="https://www.google.com/maps?q=Gatundu%2C+Kiambu+County%2C+Kenya&amp;output=embed"
        >
            <p>This map is provided by Google and loads only when you choose to view it.</p>
            <button class="button button--primary" type="button" data-load-map>Load interactive map</button>
            <noscript><p>Enable JavaScript to load the map, or use the Google Maps link below.</p></noscript>
        </div>
        <p class="contact-map__link">
            <a class="text-link" href="https://www.google.com/maps/search/?api=1&amp;query=Gatundu%2C%20Kiambu%20County%2C%20Kenya" target="_blank" rel="noopener noreferrer">
                Open Gatundu in Google Maps <span aria-hidden="true">→</span>
            </a>
        </p>
    </div>
</section>

<section class="portfolio-cta">
    <div class="container portfolio-cta__inner">
        <div>
            <p class="eyebrow">Building With Integrity</p>
            <h2>Have a business or construction enquiry?</h2>
            <p>Share your requirements and the ZBS team will follow up.</p>
        </div>
        <a class="button button--primary button--large" href="<?= h(url('request-quote.php')) ?>">Request a Quote</a>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
