<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/meta.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/flash-messages.php';
start_secure_session();
?>
<!doctype html>
<html lang="en">
<head>
    <?= render_meta_tags(isset($metaOptions) && is_array($metaOptions) ? $metaOptions : []) ?>
    <meta name="theme-color" content="#14283d">
    <link rel="stylesheet" href="<?= h(asset_url('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= h(asset_url('css/responsive.css')) ?>">
    <script src="<?= h(asset_url('js/navigation.js')) ?>" defer></script>
    <script src="<?= h(asset_url('js/cookie-consent.js')) ?>" defer></script>
    <?php foreach (isset($pageStylesheets) && is_array($pageStylesheets) ? $pageStylesheets : [] as $stylesheet): ?>
        <?php if (is_string($stylesheet) && $stylesheet !== ''): ?>
            <link rel="stylesheet" href="<?= h(asset_url($stylesheet)) ?>">
        <?php endif; ?>
    <?php endforeach; ?>
    <?php foreach (isset($pageScripts) && is_array($pageScripts) ? $pageScripts : [] as $script): ?>
        <?php if (is_string($script) && $script !== ''): ?>
            <script src="<?= h(asset_url($script)) ?>" defer></script>
        <?php endif; ?>
    <?php endforeach; ?>
</head>
<body>
    <a class="skip-link" href="#main-content">Skip to main content</a>
    <?php require __DIR__ . '/navbar.php'; ?>
    <main id="main-content">
        <?php $globalFlashMessages = render_flash_messages(); ?>
        <?php if ($globalFlashMessages !== ''): ?>
            <div class="container flash-messages" aria-live="polite"><?= $globalFlashMessages ?></div>
        <?php endif; ?>