<?php
$metaOptions = [
    'title' => 'Website Terms',
    'description' => 'General terms for using the Zetu Build Solutions website and its construction service information.',
];
require __DIR__ . '/includes/header.php';
?>

<section class="section legal-page" aria-labelledby="terms-title">
    <div class="container-narrow">
        <p class="eyebrow">Website information</p>
        <h1 id="terms-title">Website Terms</h1>
        <p class="legal-page__updated">Last reviewed: 29 December 2026</p>

        <h2>Using this website</h2>
        <p>
            This website provides general information about Zetu Build Solutions (ZBS), its services
            and ways to make an enquiry. Please use it lawfully and do not attempt to disrupt its
            operation, security or other visitors’ access.
        </p>

        <h2>Service information and quotations</h2>
        <p>
            Descriptions on this website are general. A request form is an enquiry, not an accepted
            quotation, confirmed price, schedule or construction contract. Project scope, availability,
            pricing, timing and other terms must be discussed and confirmed directly with ZBS in writing.
        </p>

        <h2>Accuracy and availability</h2>
        <p>
            ZBS aims to keep website information useful and current, but content may change and is
            provided without a guarantee that every detail is complete for a particular project.
            Website availability may be interrupted for maintenance or technical reasons.
        </p>

        <h2>External services and links</h2>
        <p>
            Links or embedded services operated by third parties are provided for convenience. Their
            content and privacy practices are controlled by those providers, not by this website.
        </p>

        <h2>Contact</h2>
        <p>
            Questions about these terms can be sent through the
            <a class="text-link" href="<?= h(url('contact.php')) ?>">Contact page</a> or by calling
            <a href="tel:<?= h(preg_replace('/[^+0-9]/', '', site_setting('company_phone', COMPANY_PHONE)) ?? '') ?>"><?= h(site_setting('company_phone', COMPANY_PHONE)) ?></a>.
        </p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>