        </main>
        <footer class="admin-footer">
            <span>&copy; <?= date('Y') ?> <?= h(site_setting('company_name', defined('APP_NAME') ? APP_NAME : 'Zetu Build Solutions')) ?></span>
            <span>Administration area</span>
        </footer>
    </div>
</div>
<script src="<?= h(url('admin/assets/js/dashboard.js')) ?>" defer></script>
</body>
</html>
