<?php
$metaOptions = [
    'title' => 'Privacy Policy',
    'description' => 'How Zetu Build Solutions handles contact, construction quotation and cookie preference information.',
];
require __DIR__ . '/includes/header.php';
?>

<section class="section legal-page" aria-labelledby="privacy-title">
    <div class="container-narrow">
        <p class="eyebrow">Your information</p>
        <h1 id="privacy-title">Privacy Policy</h1>
        <p class="legal-page__updated">Last reviewed: 29 December 2026</p>

        <p>
            Zetu Build Solutions (ZBS), based in Gatundu, Kiambu County, Kenya, uses information
            submitted through this website to respond to construction enquiries and quotation requests.
            This notice describes the information handled by the current public website.
        </p>

        <h2>Information you provide</h2>
        <p>
            Contact forms may collect your name, email address, telephone number, subject and message.
            Quotation forms may also collect project location, service, project type, optional budget
            and preferred start date, project description and additional requirements.
            If you subscribe to construction updates, your email address and subscription status are
            stored. Subscription requires a separate affirmative consent.
        </p>

        <h2>How information is used</h2>
        <ul>
            <li>To review and respond to your enquiry or quotation request.</li>
            <li>To record and manage newsletter subscriptions when you opt in.</li>
            <li>To discuss the construction work and project details you ask about.</li>
            <li>To protect forms from automated abuse and preserve your cookie choices.</li>
        </ul>

        <h2>Cookies and technical identifiers</h2>
        <p>
            The site uses an essential session cookie for form security and an essential preference
            cookie to remember your cookie choices. Newsletter subscribers also receive a secure,
            HttpOnly browser token used only to manage an unsubscribe request from that browser. It
            expires after one year. A short-lived HMAC-derived identifier is used for
            form rate limiting; the rate-limit table does not store the raw IP address. See our
            <a class="text-link" href="<?= h(url('cookie-policy.php')) ?>">Cookie Policy</a> or
            <a class="text-link" href="<?= h(url('cookie-policy.php#cookie-preferences')) ?>" data-cookie-preferences>change your cookie preferences</a>.
        </p>

        <h2>Third-party services</h2>
        <p>
            The contact page offers an optional Google Maps embed. It is not loaded until you choose
            to load the map. Opening the external map link connects you to Google, whose privacy and
            cookie practices are governed by its own notices. No analytics or advertising trackers
            are currently loaded by this website.
        </p>

        <h2>Retention and protection</h2>
        <p>
            Enquiries, quotation requests and consent records are retained only as needed for their
            stated purpose, operational requirements and applicable legal obligations. Access should
            be limited to people authorized to handle those records. Do not include passwords,
            financial account credentials or other sensitive information in a public form.
        </p>
        <p>
            Newsletter subscriptions can be withdrawn using the unsubscribe control in the footer
            from the browser used to subscribe. This website currently has no email delivery service
            configured, so it does not send newsletter messages or confirmation emails.
        </p>

        <h2>Your choices and requests</h2>
        <p>
            You may ask ZBS to access, correct or delete personal information, or raise a privacy
            concern, subject to applicable law and reasonable verification. Contact ZBS at
            <a href="tel:<?= h(preg_replace('/[^+0-9]/', '', site_setting('company_phone', COMPANY_PHONE)) ?? '') ?>"><?= h(site_setting('company_phone', COMPANY_PHONE)) ?></a> or through the
            <a class="text-link" href="<?= h(url('contact.php')) ?>">Contact page</a>.
            You may also contact Kenya’s Office of the Data Protection Commissioner where appropriate.
        </p>

        <h2>Updates</h2>
        <p>
            This notice may be updated when website features or legal requirements change. The latest
            version will be published on this page.
        </p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
