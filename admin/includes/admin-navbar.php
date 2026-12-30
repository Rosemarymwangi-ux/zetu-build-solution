<header class="admin-topbar">
    <button class="admin-menu-toggle" type="button" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open navigation">
        <span aria-hidden="true">☰</span>
    </button>
    <div class="admin-topbar-title">
        <span class="admin-eyebrow">Zetu Build Solutions</span>
        <strong><?= h($pageTitle) ?></strong>
    </div>
    <div class="admin-account">
        <span class="admin-account-details">
            <strong><?= h((string) ($currentAdmin['name'] ?? 'Administrator')) ?></strong>
            <small><?= h(ucwords(str_replace('_', ' ', (string) ($currentAdmin['role'] ?? 'admin')))) ?></small>
        </span>
        <form action="<?= h(url('admin/logout.php')) ?>" method="post">
            <?= csrf_field() ?>
            <button type="submit" class="button button-outline button-small">Sign out</button>
        </form>
    </div>
</header>
