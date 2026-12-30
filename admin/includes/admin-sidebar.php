<aside class="admin-sidebar" id="admin-sidebar" aria-label="Administration">
    <a class="admin-brand" href="<?= h(url('admin/dashboard.php')) ?>">
        <span class="admin-brand-mark" aria-hidden="true">Z</span>
        <span><strong>ZBS</strong><small>Administration</small></span>
    </a>
    <nav class="admin-nav">
        <a href="<?= h(url('admin/dashboard.php')) ?>" class="<?= str_contains($_SERVER['SCRIPT_NAME'] ?? '', 'dashboard.php') ? 'is-active' : '' ?>">
            <span aria-hidden="true">⌂</span> Dashboard
        </a>
        <?php if (admin_has_permission((string) ($currentAdmin['role'] ?? ''), 'services.manage')): ?>
            <a href="<?= h(url('admin/pages/services/index.php')) ?>"><span aria-hidden="true">▤</span> Services</a>
        <?php endif; ?>
        <?php if (admin_has_permission((string) ($currentAdmin['role'] ?? ''), 'projects.manage')): ?>
            <a href="<?= h(url('admin/pages/projects/index.php')) ?>"><span aria-hidden="true">▣</span> Projects</a>
            <a href="<?= h(url('admin/pages/gallery/index.php')) ?>"><span aria-hidden="true">▧</span> Gallery</a>
            <a href="<?= h(url('admin/pages/testimonials/index.php')) ?>"><span aria-hidden="true">✦</span> Testimonials</a>
        <?php endif; ?>
        <?php if (admin_has_permission((string) ($currentAdmin['role'] ?? ''), 'enquiries.view')): ?>
            <a href="<?= h(url('admin/pages/enquiries/index.php')) ?>"><span aria-hidden="true">✉</span> Enquiries</a>
            <a href="<?= h(url('admin/pages/enquiries/quotes.php')) ?>"><span aria-hidden="true">▧</span> Quote requests</a>
        <?php endif; ?>
        <?php if (admin_has_permission((string) ($currentAdmin['role'] ?? ''), 'settings.manage')): ?>
            <a href="<?= h(url('admin/pages/settings/general.php')) ?>"><span aria-hidden="true">⚙</span> Settings</a>
        <?php endif; ?>
        <?php if (admin_has_permission((string) ($currentAdmin['role'] ?? ''), 'users.manage')): ?>
            <a href="<?= h(url('admin/pages/users/index.php')) ?>"><span aria-hidden="true">♙</span> Administrators</a>
        <?php endif; ?>
        <a href="<?= h(url('index.php')) ?>" target="_blank" rel="noopener noreferrer"><span aria-hidden="true">↗</span> View website</a>
    </nav>
    <div class="admin-sidebar-bottom">
        <span>Building With Integrity</span>
    </div>
</aside>
