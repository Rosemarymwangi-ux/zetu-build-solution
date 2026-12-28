<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/meta.php';
?>
<!doctype html>
<html lang="en">
<head>
    <?= render_meta_tags(isset($metaOptions) && is_array($metaOptions) ? $metaOptions : []) ?>
    <meta name="theme-color" content="#14283d">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&amp;display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= h(asset_url('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= h(asset_url('css/responsive.css')) ?>">
    <script src="<?= h(asset_url('js/navigation.js')) ?>" defer></script>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <?php require __DIR__ . '/navbar.php'; ?>
    <main id="main-content">