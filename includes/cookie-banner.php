<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/CookieConsent.php';
require_once __DIR__ . '/csrf.php';

$cookieName = 'zbs_cookie_preferences';
$cookieToken = $_COOKIE[$cookieName] ?? null;
$cookieConsent = null;
if (is_string($cookieToken) && preg_match('/^[a-f0-9]{64}$/D', $cookieToken) === 1) {
    try {
        require_once dirname(__DIR__) . '/classes/Database.php';
        $cookieConnection = Database::getInstance()->getConnection();
        $cookieConsent = CookieConsent::getLatest($cookieConnection, hash('sha256', $cookieToken));
    } catch (PDOException | RuntimeException $exception) {
        error_log('Cookie preferences could not be loaded: ' . $exception->getMessage());
    }
}

$cookieConsentIsCurrent = is_array($cookieConsent)
    && ($cookieConsent['version'] ?? null) === CookieConsent::VERSION;
$cookieAnalyticsAllowed = $cookieConsentIsCurrent && $cookieConsent['analytics'];
$cookieMarketingAllowed = $cookieConsentIsCurrent && $cookieConsent['marketing'];
$cookieReturnPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
$cookieReturnPage = in_array($cookieReturnPage, [
    'index.php',
    'about.php',
    'services.php',
    'service-details.php',
    'projects.php',
    'project-details.php',
    'gallery.php',
    'testimonials.php',
    'contact.php',
    'request-quote.php',
    'privacy-policy.php',
    'cookie-policy.php',
    'terms.php',
], true) ? $cookieReturnPage : 'index.php';
$cookieReturnSlug = $_GET['slug'] ?? null;
if (
    in_array($cookieReturnPage, ['service-details.php', 'project-details.php'], true)
    && is_string($cookieReturnSlug)
    && preg_match('/^[a-z0-9][a-z0-9-]{0,199}$/D', $cookieReturnSlug) === 1
) {
    $cookieReturnPage .= '?slug=' . rawurlencode($cookieReturnSlug);
}
?>

<aside
    class="cookie-consent"
    id="cookie-consent-panel"
    aria-labelledby="cookie-consent-title"
    aria-describedby="cookie-consent-description"
    <?= $cookieConsentIsCurrent ? 'hidden' : '' ?>
>
    <div class="cookie-consent__heading">
        <p class="eyebrow">Your privacy matters</p>
        <h2 id="cookie-consent-title">Cookie preferences</h2>
        <p id="cookie-consent-description">
            Essential cookies support secure forms and remember this choice. ZBS does not currently
            load analytics or advertising trackers. Optional categories remain off unless you choose them.
        </p>
    </div>

    <form class="cookie-consent__form" action="<?= h(url('actions/cookie-preferences.php')) ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="return_to" value="<?= h($cookieReturnPage) ?>">
        <div class="cookie-consent__actions">
            <button class="button button--primary" type="submit" name="action" value="accept_all">Accept All</button>
            <button class="button button--secondary" type="submit" name="action" value="reject_optional">Reject Optional</button>
        </div>

        <details class="cookie-consent__customize" data-cookie-customize>
            <summary>Customize preferences</summary>
            <fieldset>
                <legend>Optional cookie categories</legend>
                <label class="cookie-consent__choice">
                    <input type="checkbox" checked disabled>
                    <span><strong>Essential</strong><small>Always on: session security and preference storage.</small></span>
                </label>
                <label class="cookie-consent__choice">
                    <input type="checkbox" name="analytics" value="1"<?= $cookieAnalyticsAllowed ? ' checked' : '' ?>>
                    <span><strong>Analytics</strong><small>Optional measurement cookies. None are currently loaded.</small></span>
                </label>
                <label class="cookie-consent__choice">
                    <input type="checkbox" name="marketing" value="1"<?= $cookieMarketingAllowed ? ' checked' : '' ?>>
                    <span><strong>Marketing</strong><small>Optional advertising cookies. None are currently loaded.</small></span>
                </label>
                <button class="button button--primary" type="submit" name="action" value="save_custom">Save Preferences</button>
            </fieldset>
        </details>
    </form>
</aside>
