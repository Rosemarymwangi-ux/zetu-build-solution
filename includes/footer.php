</main>

<?php $footerServices = isset($services) && is_array($services) ? $services : []; ?>
<?php $footerWhatsappNumber = preg_replace('/\D+/', '', COMPANY_WHATSAPP) ?? ''; ?>
<footer class="site-footer">
    <div class="container site-footer__main">
        <div class="site-footer__brand">
            <a class="site-footer__brand-link" href="<?= h(url('index.php')) ?>" aria-label="<?= h(APP_NAME) ?> home">
                <span class="site-footer__mark" aria-hidden="true">ZBS</span>
                <span class="site-footer__brand-name"><?= h(APP_NAME) ?></span>
            </a>
            <p class="site-footer__tagline"><?= h(APP_TAGLINE) ?></p>
            <p class="site-footer__summary">
                Construction services grounded in quality, integrity and professionalism.
                Proudly based in Gatundu, Kiambu County.
            </p>
        </div>

        <div class="site-footer__column">
            <h2 class="site-footer__title">Explore</h2>
            <ul class="site-footer__links">
                <li><a href="<?= h(url('index.php')) ?>">Home</a></li>
                <li><a href="<?= h(url('about.php')) ?>">About Us</a></li>
                <li><a href="<?= h(url('services.php')) ?>">Services</a></li>
                <li><a href="<?= h(url('projects.php')) ?>">Projects</a></li>
                <li><a href="<?= h(url('gallery.php')) ?>">Gallery</a></li>
                <li><a href="<?= h(url('contact.php')) ?>">Contact</a></li>
            </ul>
        </div>

        <div class="site-footer__column site-footer__services">
            <h2 class="site-footer__title">Our services</h2>
            <ul class="site-footer__links">
                <?php if ($footerServices !== []): ?>
                    <?php foreach ($footerServices as $service): ?>
                        <li><a href="<?= h(url('services.php')) ?>"><?= h((string) $service['name']) ?></a></li>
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
                    <a href="tel:+254729802256"><?= h(COMPANY_PHONE) ?></a>
                </li>
                <li>
                    <span class="site-footer__contact-label">WhatsApp</span>
                    <a href="https://wa.me/<?= h($footerWhatsappNumber) ?>">Message our team</a>
                </li>
                <li>
                    <span class="site-footer__contact-label">Location</span>
                    <span><?= h(COMPANY_LOCATION) ?></span>
                </li>
            </ul>
            <a class="site-footer__quote" href="<?= h(url('request-quote.php')) ?>">Request a Quote <span aria-hidden="true">→</span></a>
        </div>
    </div>

    <div class="site-footer__bottom">
        <div class="container site-footer__bottom-inner">
            <p>&copy; <?= h(date('Y')) ?> <?= h(APP_NAME) ?>. All rights reserved.</p>
            <div class="site-footer__legal">
                <a href="<?= h(url('privacy-policy.php')) ?>">Privacy Policy</a>
                <a href="<?= h(url('cookie-policy.php')) ?>">Cookie Policy</a>
                <a href="<?= h(url('terms.php')) ?>">Terms</a>
            </div>
        </div>
    </div>
</footer>
</body>
</html>