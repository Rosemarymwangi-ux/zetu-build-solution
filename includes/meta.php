<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function render_meta_tags(array $options = []): string
{
    $companyName = site_setting('company_name', APP_NAME);
    $companyTagline = site_setting('company_tagline', APP_TAGLINE);
    $companyLocation = site_setting('company_location', COMPANY_LOCATION);
    $companyPhone = site_setting('company_phone', COMPANY_PHONE);
    $title = isset($options['title']) && is_string($options['title']) && $options['title'] !== ''
        ? $options['title'] . ' | ' . $companyName
        : $companyName . ' - ' . $companyTagline;
    $description = isset($options['description']) && is_string($options['description'])
        ? $options['description']
        : site_setting('site_description', $companyName . ' - ' . $companyTagline . ', based in ' . $companyLocation . '.');
    $currentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
    $canonicalPath = isset($options['canonical']) && is_string($options['canonical'])
        ? $options['canonical']
        : ($currentPage === 'index.php' ? '' : $currentPage);
    $canonical = canonical_url($canonicalPath);
    $robots = !empty($options['noindex']) ? 'noindex, nofollow' : 'index, follow';
    $socialImagePath = local_asset_path('images/hero/construction-site.jpg');
    $socialImage = $socialImagePath !== null
        ? canonical_url('assets/' . $socialImagePath)
        : null;

    $tags = '<meta charset="UTF-8">' . PHP_EOL
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">' . PHP_EOL
        . '<title>' . h($title) . '</title>' . PHP_EOL
        . '<meta name="description" content="' . h($description) . '">' . PHP_EOL
        . '<meta name="robots" content="' . h($robots) . '">' . PHP_EOL
        . '<link rel="canonical" href="' . h($canonical) . '">' . PHP_EOL
        . '<meta property="og:site_name" content="' . h($companyName) . '">' . PHP_EOL
        . '<meta property="og:locale" content="en_KE">' . PHP_EOL
        . '<meta property="og:type" content="website">' . PHP_EOL
        . '<meta property="og:title" content="' . h($title) . '">' . PHP_EOL
        . '<meta property="og:description" content="' . h($description) . '">' . PHP_EOL
        . '<meta property="og:url" content="' . h($canonical) . '">' . PHP_EOL
        . '<meta name="twitter:card" content="' . ($socialImage !== null ? 'summary_large_image' : 'summary') . '">' . PHP_EOL
        . '<meta name="twitter:title" content="' . h($title) . '">' . PHP_EOL
        . '<meta name="twitter:description" content="' . h($description) . '">';

    if ($socialImage !== null) {
        $tags .= PHP_EOL
            . '<meta property="og:image" content="' . h($socialImage) . '">' . PHP_EOL
            . '<meta property="og:image:alt" content="Illustrative construction site photograph, not a ZBS project">';
    }

    if ($currentPage === 'index.php' && empty($options['noindex'])) {
        $businessData = [
            '@context' => 'https://schema.org',
            '@type' => 'HomeAndConstructionBusiness',
            'name' => $companyName,
            'description' => $description,
            'url' => $canonical,
            'telephone' => $companyPhone,
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Gatundu',
                'addressRegion' => 'Kiambu County',
                'addressCountry' => 'KE',
            ],
        ];
        $encodedBusinessData = json_encode(
            $businessData,
            JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
        );
        if (is_string($encodedBusinessData)) {
            $tags .= PHP_EOL . '<script type="application/ld+json">' . $encodedBusinessData . '</script>';
        }
    }

    return $tags;
}