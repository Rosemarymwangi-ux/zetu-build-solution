<?php
$metaOptions = [
    'title' => 'Cookie Policy',
    'description' => 'Learn about essential cookies used by Zetu Build Solutions and how to manage your preferences.',
];
require __DIR__ . '/includes/header.php';
?>

<section class="section legal-page" aria-labelledby="cookie-policy-title">
    <div class="container-narrow">
        <p class="eyebrow">Privacy choices</p>
        <h1 id="cookie-policy-title">Cookie Policy</h1>
        <p class="legal-page__updated">Last reviewed: 29 December 2026</p>
        <p>
            This page describes cookies used by the current Zetu Build Solutions (ZBS) website.
            Cookies help maintain essential site functions and remember your preferences.
        </p>

        <h2>Cookies used on this website</h2>
        <div class="table-scroll">
            <table class="data-table">
                <thead>
                    <tr>
                        <th scope="col">Cookie</th>
                        <th scope="col">Purpose</th>
                        <th scope="col">Duration</th>
                        <th scope="col">Category</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <th scope="row">PHP session cookie</th>
                        <td>Supports secure form sessions and CSRF protection.</td>
                        <td>Session</td>
                        <td>Essential</td>
                    </tr>
                    <tr>
                        <th scope="row">zbs_cookie_preferences</th>
                        <td>Remembers your cookie preference record and choice.</td>
                        <td>Up to 180 days</td>
                        <td>Essential</td>
                    </tr>
                    <tr>
                        <th scope="row">zbs_newsletter_unsubscribe</th>
                        <td>Secure, HttpOnly token that lets the subscribing browser withdraw its newsletter subscription.</td>
                        <td>Up to one year</td>
                        <td>Essential for the requested subscription</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <h2>Optional cookies and tracking</h2>
        <p>
            The current website does not load analytics or advertising trackers. Optional analytics
            and marketing cookies therefore remain off. If optional services are added later, this
            policy and the consent choices will be updated before they are enabled.
        </p>

        <h2>Maps and external services</h2>
        <p>
            A Google Maps frame is offered on the Contact page and is loaded only after you select
            “Load map.” Using that feature connects your browser to Google and may be subject to
            Google’s own privacy and cookie practices. You can instead use the direct map link or
            view the location as Gatundu, Kiambu County, Kenya.
        </p>

        <h2>Managing your choice</h2>
        <p>
            You can change your choice at any time using the cookie preferences control in the site
            footer. Rejecting optional cookies does not disable essential session or security features.
        </p>
        <p id="cookie-preferences">
            <button type="button" class="button button--secondary" data-cookie-preferences>
                Open cookie preferences
            </button>
        </p>

        <h2>Contact</h2>
        <p>
            For questions about this policy or your information, contact ZBS on
            <a href="tel:<?= h(preg_replace('/[^+0-9]/', '', site_setting('company_phone', COMPANY_PHONE)) ?? '') ?>"><?= h(site_setting('company_phone', COMPANY_PHONE)) ?></a> or use the
            <a class="text-link" href="<?= h(url('contact.php')) ?>">Contact page</a>.
        </p>
    </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
