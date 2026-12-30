<?php
declare(strict_types=1);

$pageTitle = isset($pageTitle) && is_string($pageTitle) ? $pageTitle : 'Admin';
$currentAdmin = isset($currentAdmin) && is_array($currentAdmin) ? $currentAdmin : [];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= h($pageTitle) ?> | <?= h(defined('APP_NAME') ? APP_NAME : 'Zetu Build Solutions') ?> Admin</title>
    <link rel="icon" href="<?= h(asset_url('images/favicon.png')) ?>">
    <link rel="stylesheet" href="<?= h(asset_url('css/style.css')) ?>">
    <link rel="stylesheet" href="<?= h(asset_url('css/responsive.css')) ?>">
    <link rel="stylesheet" href="<?= h(url('admin/assets/css/dashboard.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">
    <?php require __DIR__ . '/admin-sidebar.php'; ?>
    <div class="admin-main">
        <?php require __DIR__ . '/admin-navbar.php'; ?>
        <main class="admin-content" id="admin-main">
