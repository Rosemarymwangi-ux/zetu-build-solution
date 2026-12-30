</main>

<?php
require_once __DIR__ . '/csrf.php';
$footerServices = isset($services) && is_array($services) ? $services : [];
$footerSocialProfiles = [];
$footerCompanyName = site_setting('company_name', APP_NAME);
$footerCompanyTagline = site_setting('company_tagline', APP_TAGLINE);
$footerCompanyDescription = site_setting(
    'site_description',
    'Construction services grounded in quality, integrity and professionalism in Gatundu, Kiambu County.'
);
$footerPhone = site_setting('company_phone', COMPANY_PHONE);
$footerEmail = site_setting('company_email', '');
$footerWhatsappNumber = preg_replace('/\D+/', '', site_setting('company_whatsapp', COMPANY_WHATSAPP)) ?? '';
$footerLocation = site_setting('company_address', site_setting('company_location', COMPANY_LOCATION));
$footerSocialSettings = [
    'facebook_url' => ['Facebook', ['facebook.com', 'www.facebook.com']],
    'instagram_url' => ['Instagram', ['instagram.com', 'www.instagram.com']],
    'linkedin_url' => ['LinkedIn', ['linkedin.com', 'www.linkedin.com']],
    'youtube_url' => ['YouTube', ['youtube.com', 'www.youtube.com', 'youtu.be']],
    'tiktok_url' => ['TikTok', ['tiktok.com', 'www.tiktok.com']],
    'x_url' => ['X', ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com']],
];

try {
    require_once dirname(__DIR__) . '/classes/Database.php';
    require_once dirname(__DIR__) . '/classes/Service.php';
    $footerConnection = Database::getInstance()->getConnection();

    if (!isset($services) || !is_array($services)) {
        $footerServices = Service::getPublished($footerConnection, 50);
    }

    $settingKeys = array_keys($footerSocialSettings);
    $placeholders = [];
    $parameters = [];
    foreach ($settingKeys as $index => $settingKey) {
        $placeholder = 'setting_' . $index;
        $placeholders[] = ':' . $placeholder;
        $parameters[$placeholder] = $settingKey;
    }
    $settingsStatement = $footerConnection->prepare(
        'SELECT setting_key, setting_value
         FROM site_settings
         WHERE setting_key IN (' . implode(', ', $placeholders) . ')'
    );
    $settingsStatement->execute($parameters);

    foreach ($settingsStatement->fetchAll() as $setting) {
        $key = is_string($setting['setting_key'] ?? null) ? $setting['setting_key'] : '';
        $profileUrl = is_string($setting['setting_value'] ?? null) ? trim($setting['setting_value']) : '';
        if (!isset($footerSocialSettings[$key])) {
            continue;
        }

        $profileParts = parse_url($profileUrl);
        $allowedHosts = $footerSocialSettings[$key][1];
        if (
            is_array($profileParts)
            && strtolower((string) ($profileParts['scheme'] ?? '')) === 'https'
            && in_array(strtolower((string) ($profileParts['host'] ?? '')), $allowedHosts, true)
            && isset($profileParts['path'])
            && trim($profileParts['path'], '/') !== ''
            && !isset($profileParts['user'])
            && !isset($profileParts['pass'])
            && !isset($profileParts['fragment'])
        ) {
            $footerSocialProfiles[] = [
                'label' => $footerSocialSettings[$key][0],
                'url' => $profileUrl,
            ];
        }
    }
} catch (PDOException | RuntimeException $exception) {
    error_log('Footer service or social links could not be loaded: ' . $exception->getMessage());
}
?>
<footer class="site-footer">
    <div class="container site-footer__main">
        <div class="site-footer__brand">
            <a class="site-footer__brand-link" href="<?= h(url('index.php')) ?>" aria-label="<?= h($footerCompanyName) ?> home">
                <span class="site-footer__mark" aria-hidden="true">ZBS</span>
                <span class="site-footer__brand-name"><?= h($footerCompanyName) ?></span>
            </a>
            <p class="site-footer__tagline"><?= h($footerCompanyTagline) ?></p>
            <p class="site-footer__summary"><?= h($footerCompanyDescription) ?></p>
            <form id="newsletter" class="site-footer__newsletter" action="<?= h(url('actions/newsletter-submit.php')) ?>" method="post">
                <?= csrf_field() ?>
                <label for="footer-newsletter-email">Construction updates by email</label>
                <div class="site-footer__newsletter-row">
                    <input id="footer-newsletter-email" name="email" type="email" maxlength="190" autocomplete="email" required>
                    <button type="submit">Subscribe</button>
                </div>
                <label class="site-footer__newsletter-consent">
                    <input type="checkbox" name="newsletter_consent" value="1" required>
                    <span>I agree to receive occasional email updates from ZBS. I can unsubscribe at any time.</span>
                </label>
                <div class="site-footer__form-trap" aria-hidden="true">
                    <input type="text" name="company_website" tabindex="-1" autocomplete="off" aria-hidden="true">
                </div>
            </form>
            <form class="site-footer__newsletter-unsubscribe" action="<?= h(url('actions/newsletter-unsubscribe.php')) ?>" method="post">
                <?= csrf_field() ?>
                <button type="submit">Unsubscribe from this browser</button>
            </form>
            <?php if ($footerSocialProfiles !== []): ?>
                <nav class="site-footer__social" aria-label="ZBS social media">
                    <?php foreach ($footerSocialProfiles as $profile): ?>
                        <a href="<?= h($profile['url']) ?>" target="_blank" rel="noopener noreferrer"><?= h($profile['label']) ?></a>
                    <?php endforeach; ?>
                </nav>
            <?php endif; ?>
        </div>

        <div class="site-footer__column">
            <h2 class="site-footer__title">Explore</h2>
            <ul class="site-footer__links">
                <li><a href="<?= h(url('index.php')) ?>">Home</a></li>
                <li><a href="<?= h(url('about.php')) ?>">About Us</a></li>
                <li><a href="<?= h(url('services.php')) ?>">Services</a></li>
                <li><a href="<?= h(url('projects.php')) ?>">Projects</a></li>
                <li><a href="<?= h(url('gallery.php')) ?>">Gallery</a></li>
                <li><a href="<?= h(url('testimonials.php')) ?>">Testimonials</a></li>
                <li><a href="<?= h(url('contact.php')) ?>">Contact</a></li>
                <li><a href="<?= h(url('request-quote.php')) ?>">Request a Quote</a></li>
            </ul>
        </div>

        <div class="site-footer__column site-footer__services">
            <h2 class="site-footer__title">Our services</h2>
            <ul class="site-footer__links">
                <?php if ($footerServices !== []): ?>
                    <?php foreach ($footerServices as $service): ?>
                        <?php
                        $serviceName = is_string($service['name'] ?? null) ? $service['name'] : '';
                        $serviceSlug = is_string($service['slug'] ?? null) ? $service['slug'] : '';
                        $serviceUrl = preg_match('/^[a-z0-9][a-z0-9-]{0,169}$/D', $serviceSlug) === 1
                            ? 'services.php#service-' . $serviceSlug
                            : 'services.php';
                        ?>
                        <?php if ($serviceName !== ''): ?>
                            <li><a href="<?= h(url($serviceUrl)) ?>"><?= h($serviceName) ?></a></li>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php else: ?>
                    <li><a href="<?= h(url('services.php')) ?>">Explore our services</a></li>
                <?php endif; ?>
            </ul>
        </div>

        <div class="site-footer__column site-footer__contact">
            <h2 class="site-footer__title">Contact ZBS</h2>
            <ul class="site-footer__contact-list">
                <li>
                    <span class="site-footer__contact-label">Telephone</span>
                    <a href="tel:<?= h(preg_replace('/[^+0-9]/', '', $footerPhone) ?? '') ?>"><?= h($footerPhone) ?></a>
                </li>
                <?php if (filter_var($footerEmail, FILTER_VALIDATE_EMAIL) !== false): ?>
                    <li>
                        <span class="site-footer__contact-label">Email</span>
                        <a href="mailto:<?= h($footerEmail) ?>"><?= h($footerEmail) ?></a>
                    </li>
                <?php endif; ?>
                <li>
                    <span class="site-footer__contact-label">WhatsApp</span>
                    <a href="https://wa.me/<?= h($footerWhatsappNumber) ?>" rel="noopener noreferrer">Message our team</a>
                </li>
                <li>
                    <span class="site-footer__contact-label">Location</span>
                    <span><?= h($footerLocation) ?></span>
                </li>
            </ul>
            <a class="site-footer__quote" href="<?= h(url('request-quote.php')) ?>">Request a Quote <span aria-hidden="true">→</span></a>
        </div>
    </div>

    <div class="site-footer__bottom">
        <div class="container site-footer__bottom-inner">
            <p>&copy; <?= h(date('Y')) ?> <?= h($footerCompanyName) ?>. All rights reserved.</p>
            <div class="site-footer__legal">
                <a href="<?= h(url('privacy-policy.php')) ?>">Privacy Policy</a>
                <a href="<?= h(url('cookie-policy.php')) ?>">Cookie Policy</a>
                <a href="<?= h(url('terms.php')) ?>">Terms</a>
                <a class="site-footer__preferences" href="<?= h(url('cookie-policy.php#cookie-preferences')) ?>" data-cookie-preferences>Cookie Preferences</a>
            </div>
        </div>
    </div>
</footer>
<?php require __DIR__ . '/cookie-banner.php'; ?>
</body>
</html>