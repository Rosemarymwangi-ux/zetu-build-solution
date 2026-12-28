<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function render_meta_tags(array $options = []): string
{
    $title = isset($options['title']) && is_string($options['title']) && $options['title'] !== ''
        ? $options['title'] . ' | ' . APP_NAME
        : APP_NAME . ' - ' . APP_TAGLINE;
    $description = isset($options['description']) && is_string($options['description'])
        ? $options['description']
        : APP_NAME . ' - ' . APP_TAGLINE . ', based in ' . COMPANY_LOCATION . '.';
    $canonical = isset($options['canonical']) && is_string($options['canonical'])
        ? $options['canonical']
        : url();
    $robots = !empty($options['noindex']) ? 'noindex, nofollow' : 'index, follow';

    return '<meta charset="UTF-8">' . PHP_EOL
        . '<meta name="viewport" content="width=device-width, initial-scale=1.0">' . PHP_EOL
        . '<title>' . h($title) . '</title>' . PHP_EOL
        . '<meta name="description" content="' . h($description) . '">' . PHP_EOL
        . '<meta name="robots" content="' . h($robots) . '">' . PHP_EOL
        . '<link rel="canonical" href="' . h($canonical) . '">' . PHP_EOL
        . '<meta property="og:type" content="website">' . PHP_EOL
        . '<meta property="og:title" content="' . h($title) . '">' . PHP_EOL
        . '<meta property="og:description" content="' . h($description) . '">' . PHP_EOL
        . '<meta property="og:url" content="' . h($canonical) . '">';
}