<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

$scriptPath = isset($_SERVER['SCRIPT_NAME']) ? (string) parse_url((string) $_SERVER['SCRIPT_NAME'], PHP_URL_PATH) : '';
$currentPage = strtolower(basename($scriptPath));
$navigationCompanyName = site_setting('company_name', APP_NAME);
$navigationTagline = site_setting('company_tagline', APP_TAGLINE);
$activePage = [
    'service-details.php' => 'services.php',
    'project-details.php' => 'projects.php',
][$currentPage] ?? $currentPage;
$navigationItems = [
    'index.php' => ['label' => 'Home', 'href' => 'index.php'],
    'about.php' => ['label' => 'About Us', 'href' => 'about.php'],
    'services.php' => ['label' => 'Services', 'href' => 'services.php'],
    'projects.php' => ['label' => 'Projects', 'href' => 'projects.php'],
    'gallery.php' => ['label' => 'Gallery', 'href' => 'gallery.php'],
    'contact.php' => ['label' => 'Contact', 'href' => 'contact.php'],
];
?>
<header class="site-header">
    <div class="site-header__inner container-wide">
        <a class="site-brand" href="<?= h(url('index.php')) ?>" aria-label="<?= h($navigationCompanyName) ?> home">
            <span class="site-brand__mark" aria-hidden="true">ZBS</span>
            <span class="site-brand__copy">
                <span class="site-brand__name"><?= h($navigationCompanyName) ?></span>
                <span class="site-brand__tagline"><?= h($navigationTagline) ?></span>
            </span>
        </a>

        <nav class="site-navigation" aria-label="Primary navigation">
            <button
                class="site-menu-toggle"
                type="button"
                aria-controls="primary-navigation"
                aria-expanded="false"
                aria-label="Open navigation menu"
            >
                <span class="site-menu-toggle__line" aria-hidden="true"></span>
                <span class="site-menu-toggle__line" aria-hidden="true"></span>
                <span class="site-menu-toggle__line" aria-hidden="true"></span>
            </button>

            <div class="site-navigation__panel" id="primary-navigation">
                <ul class="site-navigation__list">
                    <?php foreach ($navigationItems as $page => $item): ?>
                        <?php $isActive = $activePage === $page; ?>
                        <li class="site-navigation__item">
                            <a
                                class="site-navigation__link<?= $isActive ? ' is-active' : '' ?>"
                                href="<?= h(url($item['href'])) ?>"
                                <?= $isActive ? 'aria-current="page"' : '' ?>
                            ><?= h($item['label']) ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <a
                    class="button button--primary site-navigation__quote<?= $currentPage === 'request-quote.php' ? ' is-active' : '' ?>"
                    href="<?= h(url('request-quote.php')) ?>"
                    <?= $currentPage === 'request-quote.php' ? 'aria-current="page"' : '' ?>
                >Request a Quote</a>
            </div>
        </nav>
    </div>
</header>