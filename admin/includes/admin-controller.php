<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/functions.php';
require_once dirname(__DIR__, 2) . '/includes/csrf.php';
require_once dirname(__DIR__, 2) . '/includes/flash-messages.php';
require_once dirname(__DIR__, 2) . '/classes/AdminManager.php';
require_once __DIR__ . '/admin-auth.php';

function admin_module_permission(string $module, string $action): string
{
    if ($module === 'dashboard') {
        return 'dashboard.view';
    }
    if ($module === 'enquiries' || $module === 'quotes') {
        if ($action === 'delete' || ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            return 'enquiries.manage';
        }
        return 'enquiries.view';
    }
    if ($module === 'users') {
        return 'users.manage';
    }
    if ($module === 'settings') {
        return 'settings.manage';
    }
    $permissions = [
        'services' => 'services.manage',
        'projects' => 'projects.manage',
        'gallery' => 'gallery.manage',
        'testimonials' => 'testimonials.manage',
    ];
    if (!isset($permissions[$module])) {
        throw new InvalidArgumentException('Unknown administration section.');
    }
    return $permissions[$module];
}

function admin_module_path(string $module, string $action): string
{
    $paths = [
        'dashboard' => 'admin/dashboard.php',
        'services:index' => 'admin/pages/services/index.php',
        'services:create' => 'admin/pages/services/create.php',
        'services:edit' => 'admin/pages/services/edit.php',
        'services:delete' => 'admin/pages/services/delete.php',
        'projects:index' => 'admin/pages/projects/index.php',
        'projects:create' => 'admin/pages/projects/create.php',
        'projects:edit' => 'admin/pages/projects/edit.php',
        'projects:delete' => 'admin/pages/projects/delete.php',
        'gallery:index' => 'admin/pages/gallery/index.php',
        'gallery:upload' => 'admin/pages/gallery/upload.php',
        'gallery:delete' => 'admin/pages/gallery/delete.php',
        'testimonials:index' => 'admin/pages/testimonials/index.php',
        'testimonials:create' => 'admin/pages/testimonials/create.php',
        'testimonials:edit' => 'admin/pages/testimonials/edit.php',
        'testimonials:delete' => 'admin/pages/testimonials/delete.php',
        'enquiries:index' => 'admin/pages/enquiries/index.php',
        'enquiries:view' => 'admin/pages/enquiries/view.php',
        'enquiries:delete' => 'admin/pages/enquiries/delete.php',
        'quotes:index' => 'admin/pages/enquiries/quotes.php',
        'quotes:view' => 'admin/pages/enquiries/quote-view.php',
        'quotes:delete' => 'admin/pages/enquiries/quote-delete.php',
        'users:index' => 'admin/pages/users/index.php',
        'users:create' => 'admin/pages/users/create.php',
        'users:edit' => 'admin/pages/users/edit.php',
        'settings:general' => 'admin/pages/settings/general.php',
        'settings:contact' => 'admin/pages/settings/contact.php',
        'settings:social' => 'admin/pages/settings/social.php',
    ];
    $key = $module === 'dashboard' ? 'dashboard' : $module . ':' . $action;
    if (!isset($paths[$key])) {
        throw new InvalidArgumentException('Unknown administration page.');
    }
    return $paths[$key];
}

function admin_redirect(string $module, string $action): never
{
    header('Location: ' . url(admin_module_path($module, $action)));
    exit;
}

function admin_record_id(): int
{
    $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        http_response_code(400);
        exit('A valid record ID is required.');
    }
    return $id;
}

function admin_post_record_id(): int
{
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    if ($id === false) {
        throw new InvalidArgumentException('A valid record ID is required.');
    }
    return $id;
}

function admin_request_page(): int
{
    $page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $page === false ? 1 : $page;
}

function admin_request_search(): string
{
    $search = $_GET['q'] ?? '';
    return is_string($search) ? trim(substr($search, 0, 120)) : '';
}

function admin_capture_old_values(string $scope): void
{
    start_secure_session();
    $values = [];
    foreach ($_POST as $key => $value) {
        if (
            is_string($key)
            && $key !== '_csrf_token'
            && $key !== 'password'
            && is_string($value)
        ) {
            $values[$key] = substr($value, 0, 20000);
        }
    }
    $_SESSION['_admin_old_values'][$scope] = $values;
}

/**
 * @return array<string, string>
 */
function admin_take_old_values(string $scope): array
{
    start_secure_session();
    $values = $_SESSION['_admin_old_values'][$scope] ?? [];
    unset($_SESSION['_admin_old_values'][$scope]);
    if (!is_array($values)) {
        return [];
    }
    return array_filter($values, static fn ($value): bool => is_string($value));
}

/**
 * @param list<string> $paths
 */
function admin_cleanup_unreferenced_uploads(PDO $connection, array $paths): void
{
    if ($paths === []) {
        return;
    }
    $statement = $connection->prepare(
        'SELECT
            (SELECT COUNT(*) FROM services WHERE image_path = :path1)
          + (SELECT COUNT(*) FROM projects WHERE cover_image_path = :path2)
          + (SELECT COUNT(*) FROM project_images WHERE image_path = :path3)
          + (SELECT COUNT(*) FROM gallery WHERE image_path = :path4)'
    );
    foreach (array_unique($paths) as $path) {
        $statement->execute([
            'path1' => $path,
            'path2' => $path,
            'path3' => $path,
            'path4' => $path,
        ]);
        if ((int) $statement->fetchColumn() === 0) {
            try {
                AdminUpload::deleteStoredPath($path);
            } catch (Throwable $exception) {
                error_log('Admin upload cleanup failed: ' . $exception->getMessage());
            }
        }
    }
}

function admin_handle_post(PDO $connection, array $admin, string $module, string $action): void
{
    try {
        require_csrf_token();
    } catch (RuntimeException $exception) {
        http_response_code(403);
        exit('The security token is missing or invalid. Reload the page and try again.');
    }

    $uploadedPaths = [];
    $scope = $module . ':' . $action;
    try {
        if ($module === 'settings') {
            AdminManager::saveSettings($connection, $action, $_POST, (int) $admin['id']);
            set_flash_message('success', 'Settings have been saved.');
            admin_redirect($module, $action);
        }

        if ($module === 'enquiries' || $module === 'quotes') {
            if ($action === 'delete') {
                AdminManager::delete($connection, $module, admin_post_record_id(), (int) $admin['id']);
                set_flash_message('success', 'The request has been deleted.');
                admin_redirect($module, $module === 'quotes' ? 'index' : 'index');
            }
            if ($action === 'index' || $action === 'view') {
                AdminManager::updateStatus(
                    $connection,
                    $module,
                    admin_post_record_id(),
                    is_string($_POST['status'] ?? null) ? $_POST['status'] : '',
                    (int) $admin['id']
                );
                set_flash_message('success', 'The request status has been updated.');
                if ($action === 'view') {
                    admin_redirect($module, 'view');
                }
                admin_redirect($module, 'index');
            }
        }

        if ($module === 'users' && ($action === 'create' || $action === 'edit')) {
            $id = $action === 'edit' ? admin_post_record_id() : null;
            AdminManager::saveUser($connection, $_POST, $id, (int) $admin['id']);
            set_flash_message('success', $action === 'create' ? 'Administrator created.' : 'Administrator updated.');
            admin_redirect('users', 'index');
        }

        if (($module === 'services' || $module === 'testimonials' || $module === 'projects')
            && ($action === 'create' || $action === 'edit')) {
            $id = $action === 'edit' ? admin_post_record_id() : null;
            $data = $_POST;
            $filesToSave = [];

            if ($module === 'services') {
                $uploadedPaths = AdminUpload::storeImages($_FILES['image'] ?? [], 'services');
                $filesToSave = $uploadedPaths;
            } elseif ($module === 'projects') {
                $coverPaths = AdminUpload::storeImages($_FILES['cover_image'] ?? [], 'projects');
                if (count($coverPaths) > 1) {
                    throw new InvalidArgumentException('Choose only one project cover image.');
                }
                $uploadedPaths = $coverPaths;
                if ($coverPaths !== []) {
                    $data['_cover_path'] = $coverPaths[0];
                }
                $imagePaths = AdminUpload::storeImages($_FILES['images'] ?? [], 'projects');
                $uploadedPaths = array_merge($uploadedPaths, $imagePaths);
                $filesToSave = $imagePaths;
            }

            AdminManager::save($connection, $module, $data, $id, (int) $admin['id'], $filesToSave);
            set_flash_message('success', $action === 'create' ? 'The record has been created.' : 'The record has been updated.');
            admin_redirect($module, 'index');
        }

        if ($module === 'gallery' && $action === 'upload') {
            $uploadedPaths = AdminUpload::storeImages($_FILES['images'] ?? [], 'gallery');
            AdminManager::save($connection, 'gallery', $_POST, null, (int) $admin['id'], $uploadedPaths);
            set_flash_message('success', count($uploadedPaths) . ' gallery image(s) uploaded.');
            admin_redirect('gallery', 'index');
        }

        if ($action === 'delete') {
            AdminManager::delete($connection, $module, admin_post_record_id(), (int) $admin['id']);
            set_flash_message('success', 'The record has been deleted.');
            admin_redirect($module, 'index');
        }

        http_response_code(405);
        exit('This action is not available.');
    } catch (InvalidArgumentException $exception) {
        admin_capture_old_values($scope);
        admin_cleanup_unreferenced_uploads($connection, $uploadedPaths);
        set_flash_message('error', $exception->getMessage());
    } catch (PDOException $exception) {
        error_log('Admin database operation failed: ' . $exception->getMessage());
        admin_capture_old_values($scope);
        admin_cleanup_unreferenced_uploads($connection, $uploadedPaths);
        set_flash_message('error', 'The operation could not be completed. Check the submitted information and try again.');
    } catch (Throwable $exception) {
        error_log('Admin operation failed: ' . $exception->getMessage());
        admin_cleanup_unreferenced_uploads($connection, $uploadedPaths);
        set_flash_message('error', 'The operation could not be completed. Please try again.');
    }

    admin_redirect($module, $action);
}

function admin_render_module(string $module, string $action = 'index'): void
{
    $permission = admin_module_permission($module, $action);
    $currentAdmin = require_admin_page($permission);
    $connection = Database::getInstance()->getConnection();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
        admin_handle_post($connection, $currentAdmin, $module, $action);
    }

    $pageTitle = admin_page_title($module, $action);
    require __DIR__ . '/admin-header.php';
    echo render_admin_flash_messages();

    if ($module === 'dashboard') {
        admin_render_dashboard($connection, $currentAdmin);
    } elseif ($module === 'settings') {
        admin_render_settings($connection, $action);
    } elseif ($action === 'index') {
        admin_render_list($connection, $module);
    } elseif ($action === 'view') {
        admin_render_record_view($connection, $module, admin_record_id());
    } elseif ($action === 'delete') {
        admin_render_delete_confirmation($connection, $module, admin_record_id());
    } elseif ($module === 'gallery' && $action === 'upload') {
        admin_render_form($connection, $module, $action, null);
    } elseif ($action === 'create' || $action === 'edit') {
        $record = $action === 'edit' ? AdminManager::find($connection, $module, admin_record_id()) : null;
        if ($action === 'edit' && $record === null) {
            http_response_code(404);
            echo '<div class="admin-alert error" role="alert">This record was not found.</div>';
        } else {
            admin_render_form($connection, $module, $action, $record);
        }
    }

    require __DIR__ . '/admin-footer.php';
}

function render_admin_flash_messages(): string
{
    $html = '';
    foreach (get_flash_messages() as $message) {
        if (!is_array($message) || !isset($message['type'], $message['message'])) {
            continue;
        }
        $type = $message['type'] === 'error' ? 'error' : 'success';
        $role = $type === 'error' ? 'alert' : 'status';
        $html .= '<div class="admin-alert' . ($type === 'error' ? ' error' : '') . '" role="' . $role . '">'
            . h((string) $message['message']) . '</div>';
    }
    return $html;
}

function admin_page_title(string $module, string $action): string
{
    $titles = [
        'dashboard' => 'Dashboard',
        'services' => 'Services',
        'projects' => 'Projects',
        'gallery' => 'Project gallery',
        'testimonials' => 'Testimonials',
        'enquiries' => 'Contact enquiries',
        'quotes' => 'Quote requests',
        'users' => 'Administrators',
        'settings' => 'Website settings',
    ];
    $title = $titles[$module] ?? 'Administration';
    if ($action === 'create') {
        return 'Add ' . rtrim($title, 's');
    }
    if ($action === 'edit') {
        return 'Edit ' . rtrim($title, 's');
    }
    if ($action === 'upload') {
        return 'Upload gallery images';
    }
    if ($action === 'view') {
        return $module === 'quotes' ? 'Quote request details' : 'Enquiry details';
    }
    if ($action === 'delete') {
        return 'Confirm deletion';
    }
    if ($module === 'settings') {
        return ucfirst($action) . ' settings';
    }
    return $title;
}

function admin_render_dashboard(PDO $connection, array $currentAdmin): void
{
    $canViewEnquiries = admin_has_permission((string) $currentAdmin['role'], 'enquiries.view');
    $dashboard = AdminManager::dashboard($connection, $canViewEnquiries);
    echo '<div class="admin-page-heading"><div><h1>Dashboard</h1><p>Current content and recent activity for your website.</p></div>'
        . '<div class="admin-actions">';
    if (admin_has_permission((string) $currentAdmin['role'], 'projects.manage')) {
        echo '<a class="button button-gold" href="' . h(url('admin/pages/projects/create.php')) . '">Add project</a>';
    }
    if (admin_has_permission((string) $currentAdmin['role'], 'services.manage')) {
        echo '<a class="button button-outline" href="' . h(url('admin/pages/services/create.php')) . '">Add service</a>';
    }
    echo '</div></div><section class="admin-stats" aria-label="Website totals">';

    $labels = [
        'projects' => 'Projects',
        'services' => 'Services',
        'enquiries' => 'Enquiries',
        'quote_requests' => 'Quote requests',
        'testimonials' => 'Testimonials',
        'gallery' => 'Gallery images',
    ];
    foreach ($labels as $key => $label) {
        echo '<article class="admin-stat-card"><span>' . h($label) . '</span><strong>'
            . number_format((int) $dashboard['counts'][$key]) . '</strong><small>All records</small></article>';
    }
    echo '</section><div class="admin-dashboard-grid">';
    admin_render_dashboard_projects($dashboard['projects']);
    if ($canViewEnquiries) {
        admin_render_dashboard_enquiries($dashboard['enquiries']);
        admin_render_dashboard_quotes($dashboard['quotes']);
    }
    admin_render_dashboard_activity($dashboard['activity']);
    echo '</div>';
}

function admin_render_dashboard_projects(array $projects): void
{
    echo '<section class="admin-card"><h2>Recent projects</h2>';
    if ($projects === []) {
        echo '<p class="admin-empty">No projects have been created.</p>';
    } else {
        echo '<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Project</th><th>Status</th><th>Updated</th></tr></thead><tbody>';
        foreach ($projects as $project) {
            echo '<tr><td><a href="' . h(url('admin/pages/projects/edit.php?id=' . (int) $project['id'])) . '">'
                . h((string) $project['title']) . '</a></td><td>' . admin_badge((string) $project['status'])
                . '</td><td>' . h((string) $project['updated_at']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</section>';
}

function admin_render_dashboard_enquiries(array $enquiries): void
{
    echo '<section class="admin-card"><h2>Recent contact enquiries</h2>';
    if ($enquiries === []) {
        echo '<p class="admin-empty">No contact enquiries yet.</p>';
    } else {
        echo '<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Contact</th><th>Subject</th><th>Status</th></tr></thead><tbody>';
        foreach ($enquiries as $row) {
            echo '<tr><td><a href="' . h(url('admin/pages/enquiries/view.php?id=' . (int) $row['id'])) . '">'
                . h((string) $row['name']) . '</a></td><td>' . h((string) ($row['subject'] ?? '—'))
                . '</td><td>' . admin_badge((string) $row['status']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '<p><a href="' . h(url('admin/pages/enquiries/index.php')) . '">View all enquiries</a></p></section>';
}

function admin_render_dashboard_quotes(array $quotes): void
{
    echo '<section class="admin-card"><h2>Recent quote requests</h2>';
    if ($quotes === []) {
        echo '<p class="admin-empty">No quote requests yet.</p>';
    } else {
        echo '<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Customer</th><th>Project type</th><th>Status</th></tr></thead><tbody>';
        foreach ($quotes as $row) {
            echo '<tr><td><a href="' . h(url('admin/pages/enquiries/quote-view.php?id=' . (int) $row['id'])) . '">'
                . h((string) $row['name']) . '</a></td><td>' . h((string) ($row['project_type'] ?? '—'))
                . '</td><td>' . admin_badge((string) $row['status']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '<p><a href="' . h(url('admin/pages/enquiries/quotes.php')) . '">View all quote requests</a></p></section>';
}

function admin_render_dashboard_activity(array $activities): void
{
    echo '<section class="admin-card"><h2>Recent administrative activity</h2>';
    if ($activities === []) {
        echo '<p class="admin-empty">No administrative activity has been recorded.</p>';
    } else {
        echo '<div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>Action</th><th>Administrator</th><th>When</th></tr></thead><tbody>';
        foreach ($activities as $activity) {
            $description = trim(str_replace('_', ' ', (string) $activity['action']));
            if (!empty($activity['entity_type'])) {
                $description .= ' ' . str_replace('_', ' ', (string) $activity['entity_type']);
            }
            echo '<tr><td>' . h(ucfirst($description)) . '</td><td>'
                . h((string) ($activity['admin_name'] ?? 'System/removed admin')) . '</td><td>'
                . h((string) $activity['created_at']) . '</td></tr>';
        }
        echo '</tbody></table></div>';
    }
    echo '</section>';
}

function admin_badge(string $value): string
{
    $class = preg_replace('/[^a-z0-9_-]/i', '', strtolower($value)) ?? '';
    return '<span class="admin-badge is-' . h($class) . '">' . h(str_replace('_', ' ', $value)) . '</span>';
}

function admin_render_list(PDO $connection, string $module): void
{
    $entity = $module === 'enquiries' ? 'enquiries' : ($module === 'quotes' ? 'quotes' : $module);
    $search = admin_request_search();
    $result = AdminManager::list($connection, $entity, $search, admin_request_page());
    $isEditor = isset($_GET['q']);
    $createLinks = [
        'services' => ['Create service', 'admin/pages/services/create.php'],
        'projects' => ['Create project', 'admin/pages/projects/create.php'],
        'gallery' => ['Upload images', 'admin/pages/gallery/upload.php'],
        'testimonials' => ['Add testimonial', 'admin/pages/testimonials/create.php'],
        'users' => ['Add administrator', 'admin/pages/users/create.php'],
    ];
    $descriptions = [
        'services' => 'Manage public service content and display order.',
        'projects' => 'Manage project details, publication status, and images.',
        'gallery' => 'Manage images published in the project gallery.',
        'testimonials' => 'Manage client feedback. Publish only verified testimonials with permission.',
        'enquiries' => 'Review contact messages and update their workflow status.',
        'quotes' => 'Review quote requests and update their workflow status.',
        'users' => 'Manage administrator accounts and roles.',
    ];
    echo '<div class="admin-page-heading"><div><h1>' . h(admin_page_title($module, 'index')) . '</h1><p>'
        . h($descriptions[$module] ?? '') . '</p></div><div class="admin-actions">';
    if (isset($createLinks[$module])) {
        echo '<a class="button button-gold" href="' . h(url($createLinks[$module][1])) . '">'
            . h($createLinks[$module][0]) . '</a>';
    }
    echo '</div></div><section class="admin-card">';
    echo '<form class="admin-search" action="' . h(url(admin_module_path($module, 'index'))) . '" method="get">'
        . '<label class="sr-only" for="admin-search-input">Search records</label>'
        . '<input id="admin-search-input" type="search" name="q" value="' . h($search) . '" placeholder="Search records">'
        . '<button class="button" type="submit">Search</button>';
    if ($search !== '') {
        echo '<a class="button button-outline" href="' . h(url(admin_module_path($module, 'index'))) . '">Clear</a>';
    }
    echo '</form>';

    if ($result['rows'] === []) {
        echo '<p class="admin-empty">' . ($search === '' ? 'No records have been added yet.' : 'No records match that search.') . '</p>';
    } else {
        echo '<div class="admin-table-wrap"><table class="admin-table">';
        admin_render_table_header($module);
        echo '<tbody>';
        foreach ($result['rows'] as $row) {
            admin_render_table_row($connection, $module, $row);
        }
        echo '</tbody></table></div>';
        admin_render_pagination($module, $result['page'], $result['pages'], $search);
    }
    echo '</section>';
}

function admin_render_table_header(string $module): void
{
    $headings = [
        'services' => ['Service', 'Summary', 'Status', 'Order', 'Actions'],
        'projects' => ['Project', 'Service', 'Location', 'Status', 'Actions'],
        'gallery' => ['Image', 'Description', 'Linked content', 'Status', 'Actions'],
        'testimonials' => ['Client', 'Testimonial', 'Rating', 'Status', 'Actions'],
        'enquiries' => ['Contact', 'Subject', 'Received', 'Status', 'Actions'],
        'quotes' => ['Customer', 'Project', 'Service', 'Received', 'Status', 'Actions'],
        'users' => ['Administrator', 'Email', 'Role', 'Status', 'Last login', 'Actions'],
    ];
    echo '<thead><tr>';
    foreach ($headings[$module] ?? [] as $heading) {
        echo '<th scope="col">' . h($heading) . '</th>';
    }
    echo '</tr></thead>';
}

function admin_render_table_row(PDO $connection, string $module, array $row): void
{
    $id = (int) $row['id'];
    echo '<tr>';
    if ($module === 'services') {
        echo '<td><strong>' . h((string) $row['name']) . '</strong><br><span class="admin-muted">' . h((string) $row['slug']) . '</span></td>'
            . '<td>' . h((string) $row['summary']) . '</td><td>' . admin_badge((string) $row['status']) . '</td><td>'
            . h((string) $row['sort_order']) . '</td>';
        admin_action_cell('services', $id, true);
    } elseif ($module === 'projects') {
        echo '<td><strong>' . h((string) $row['title']) . '</strong><br><span class="admin-muted">' . h((string) $row['slug']) . '</span></td>'
            . '<td>' . h((string) ($row['service_name'] ?? '—')) . '</td><td>' . h((string) ($row['location'] ?? '—'))
            . '</td><td>' . admin_badge((string) $row['status']) . '</td>';
        admin_action_cell('projects', $id, true);
    } elseif ($module === 'gallery') {
        $image = local_asset_path(is_string($row['image_path'] ?? null) ? $row['image_path'] : null);
        echo '<td>' . ($image === null ? '<span class="admin-muted">Image unavailable</span>' :
            '<img class="admin-thumb" src="' . h(asset_url($image)) . '" alt="' . h((string) $row['alt_text']) . '">')
            . '</td><td>' . h((string) $row['alt_text']) . '<br><span class="admin-muted">'
            . h((string) ($row['caption'] ?? '')) . '</span></td><td>'
            . h((string) ($row['project_title'] ?? $row['service_name'] ?? '—')) . '</td><td>'
            . admin_badge((string) $row['status']) . '</td>';
        admin_action_cell('gallery', $id, true);
    } elseif ($module === 'testimonials') {
        echo '<td><strong>' . h((string) $row['customer_name']) . '</strong><br><span class="admin-muted">'
            . h((string) ($row['role_or_company'] ?? '')) . '</span></td><td>' . h((string) $row['quote'])
            . '</td><td>' . h($row['rating'] === null ? 'Not rated' : (string) $row['rating'] . ' / 5')
            . '</td><td>' . admin_badge((string) $row['status']) . '</td>';
        admin_action_cell('testimonials', $id, true);
    } elseif ($module === 'enquiries') {
        echo '<td><strong>' . h((string) $row['name']) . '</strong><br><a href="mailto:' . h((string) $row['email']) . '">'
            . h((string) $row['email']) . '</a></td><td>' . h((string) ($row['subject'] ?? '—'))
            . '</td><td>' . h((string) $row['created_at']) . '</td><td>';
        admin_status_form('enquiries', $id, (string) $row['status']);
        echo '</td>';
        admin_action_cell('enquiries', $id, false);
    } elseif ($module === 'quotes') {
        echo '<td><strong>' . h((string) $row['name']) . '</strong><br><a href="mailto:' . h((string) $row['email']) . '">'
            . h((string) $row['email']) . '</a></td><td>' . h((string) ($row['project_type'] ?? '—'))
            . '<br><span class="admin-muted">' . h((string) ($row['project_location'] ?? '')) . '</span></td><td>'
            . h((string) ($row['service_name'] ?? '—')) . '</td><td>' . h((string) $row['created_at']) . '</td><td>';
        admin_status_form('quotes', $id, (string) $row['status']);
        echo '</td>';
        admin_action_cell('quotes', $id, false);
    } elseif ($module === 'users') {
        echo '<td><strong>' . h((string) $row['name']) . '</strong></td><td><a href="mailto:' . h((string) $row['email']) . '">'
            . h((string) $row['email']) . '</a></td><td>' . h(ucwords(str_replace('_', ' ', (string) $row['role'])))
            . '</td><td>' . admin_badge((string) $row['status']) . '</td><td>'
            . h((string) ($row['last_login_at'] ?? 'Never')) . '</td>';
        admin_action_cell('users', $id, false);
    }
    echo '</tr>';
}

function admin_action_cell(string $module, int $id, bool $canDelete): void
{
    $editRoutes = [
        'services' => 'services',
        'projects' => 'projects',
        'testimonials' => 'testimonials',
        'users' => 'users',
    ];
    $route = $module === 'quotes' ? 'quotes' : $module;
    echo '<td><div class="admin-actions">';
    if (in_array($module, ['enquiries', 'quotes'], true)) {
        $viewAction = $module === 'quotes' ? 'quote-view.php' : 'view.php';
        $path = $module === 'quotes'
            ? 'admin/pages/enquiries/quote-view.php?id=' . $id
            : 'admin/pages/enquiries/view.php?id=' . $id;
        echo '<a href="' . h(url($path)) . '">View</a>';
    } elseif (isset($editRoutes[$module])) {
        echo '<a href="' . h(url('admin/pages/' . $editRoutes[$module] . '/edit.php?id=' . $id)) . '">Edit</a>';
    }
    if ($canDelete) {
        $deletePath = $module === 'quotes'
            ? 'admin/pages/enquiries/quote-delete.php?id=' . $id
            : 'admin/pages/' . ($module === 'enquiries' ? 'enquiries' : $module) . '/delete.php?id=' . $id;
        echo '<a class="admin-danger-link" href="' . h(url($deletePath)) . '">Delete</a>';
    }
    echo '</div></td>';
}

function admin_status_form(string $module, int $id, string $status): void
{
    $options = $module === 'quotes'
        ? ['new', 'in_progress', 'quoted', 'accepted', 'declined', 'closed', 'spam']
        : ['new', 'in_progress', 'responded', 'closed', 'spam'];
    echo '<form class="admin-inline-form" method="post" action="' . h(url(admin_module_path($module, 'index'))) . '">'
        . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><label class="sr-only" for="status-'
        . $module . '-' . $id . '">Request status</label><select id="status-' . $module . '-' . $id . '" name="status">';
    foreach ($options as $option) {
        echo '<option value="' . h($option) . '"' . ($status === $option ? ' selected' : '') . '>'
            . h(str_replace('_', ' ', $option)) . '</option>';
    }
    echo '</select><button class="button button-small button-outline" type="submit">Save</button></form>';
}

function admin_render_pagination(string $module, int $page, int $pages, string $search): void
{
    if ($pages <= 1) {
        return;
    }
    echo '<nav class="admin-pagination" aria-label="Pagination">';
    for ($number = 1; $number <= $pages; $number++) {
        $query = http_build_query(array_filter([
            'page' => $number === 1 ? null : $number,
            'q' => $search === '' ? null : $search,
        ], static fn ($value): bool => $value !== null));
        $href = url(admin_module_path($module, 'index')) . ($query === '' ? '' : '?' . $query);
        if ($number === $page) {
            echo '<span class="is-current" aria-current="page">' . $number . '</span>';
        } else {
            echo '<a href="' . h($href) . '">' . $number . '</a>';
        }
    }
    echo '</nav>';
}

function admin_render_record_view(PDO $connection, string $module, int $id): void
{
    $record = AdminManager::find($connection, $module, $id);
    if ($record === null) {
        http_response_code(404);
        echo '<div class="admin-alert error" role="alert">This request was not found.</div>';
        return;
    }
    $isQuote = $module === 'quotes';
    $base = $isQuote ? 'admin/pages/enquiries/quotes.php' : 'admin/pages/enquiries/index.php';
    $delete = $isQuote ? 'admin/pages/enquiries/quote-delete.php?id=' : 'admin/pages/enquiries/delete.php?id=';
    echo '<div class="admin-page-heading"><div><h1>' . h($isQuote ? 'Quote request details' : 'Enquiry details')
        . '</h1><p>Submitted ' . h((string) $record['created_at']) . '</p></div><a class="button button-outline" href="'
        . h(url($base)) . '">Back to requests</a></div><section class="admin-card">';
    $fields = $isQuote
        ? [
            'Name' => 'name', 'Email' => 'email', 'Telephone' => 'phone', 'Service' => 'service_name',
            'Project type' => 'project_type', 'Project location' => 'project_location',
            'Budget' => 'budget', 'Preferred start date' => 'preferred_start_date',
            'Status' => 'status', 'Project details' => 'details',
        ]
        : [
            'Name' => 'name', 'Email' => 'email', 'Telephone' => 'phone', 'Subject' => 'subject',
            'Status' => 'status', 'Message' => 'message',
        ];
    echo '<dl class="admin-record-details">';
    foreach ($fields as $label => $key) {
        $value = $record[$key] ?? null;
        if ($key === 'budget' && $value !== null) {
            $value = number_format((float) $value, 2);
        }
        echo '<div><dt>' . h($label) . '</dt><dd>' . h($value === null || $value === '' ? '—' : (string) $value) . '</dd></div>';
    }
    echo '</dl></section><section class="admin-card"><h2>Update status</h2>'
        . '<form class="admin-inline-form" method="post" action="' . h(url($isQuote
            ? 'admin/pages/enquiries/quote-view.php?id=' . $id
            : 'admin/pages/enquiries/view.php?id=' . $id)) . '">'
        . csrf_field() . '<input type="hidden" name="id" value="' . $id . '"><label class="sr-only" for="detail-status">Status</label>'
        . '<select id="detail-status" name="status">';
    $statuses = $isQuote
        ? ['new', 'in_progress', 'quoted', 'accepted', 'declined', 'closed', 'spam']
        : ['new', 'in_progress', 'responded', 'closed', 'spam'];
    foreach ($statuses as $status) {
        echo '<option value="' . h($status) . '"' . ((string) $record['status'] === $status ? ' selected' : '') . '>'
            . h(str_replace('_', ' ', $status)) . '</option>';
    }
    echo '</select><button class="button" type="submit">Save status</button></form>'
        . '<p class="admin-help">Internal notes are not available in the current database schema.</p></section>'
        . '<section class="admin-card admin-danger-zone"><h2>Delete request</h2><p>This permanently removes the request from the database.</p>'
        . '<a class="button button-danger" href="' . h(url($delete . $id)) . '">Delete request</a></section>';
}

function admin_render_delete_confirmation(PDO $connection, string $module, int $id): void
{
    $entity = $module === 'quotes' ? 'quotes' : $module;
    $record = AdminManager::find($connection, $entity, $id);
    if ($record === null) {
        http_response_code(404);
        echo '<div class="admin-alert error" role="alert">This record was not found.</div>';
        return;
    }
    $name = $record['name'] ?? $record['title'] ?? $record['customer_name'] ?? $record['alt_text'] ?? 'selected record';
    $listAction = $module === 'quotes' ? 'quotes' : $module;
    echo '<div class="admin-page-heading"><div><h1>Confirm deletion</h1><p>This action cannot be undone.</p></div></div>'
        . '<section class="admin-card admin-danger-zone"><h2>Delete ' . h((string) $name) . '?</h2>'
        . '<p>Confirm only if you intend to permanently delete this record.</p>'
        . '<form method="post" action="' . h(url(admin_module_path($module, 'delete'))) . '" data-confirm="Permanently delete this record?">'
        . csrf_field() . '<input type="hidden" name="id" value="' . $id . '">'
        . '<div class="admin-form-actions"><button class="button button-danger" type="submit">Delete permanently</button>'
        . '<a class="button button-outline" href="' . h(url(admin_module_path($listAction, 'index'))) . '">Cancel</a></div></form></section>';
}

function admin_field_value(array $record, array $oldValues, string $key, string $default = ''): string
{
    $value = $oldValues[$key] ?? $record[$key] ?? $default;
    if (is_int($value) || is_float($value)) {
        return (string) $value;
    }
    return is_string($value) ? $value : $default;
}

function admin_input_field(
    string $name,
    string $label,
    string $value = '',
    string $type = 'text',
    bool $required = false,
    string $help = '',
    int $maxLength = 255
): void {
    echo '<div class="admin-field"><label for="field-' . h($name) . '">' . h($label)
        . ($required ? ' <span aria-hidden="true">*</span>' : '') . '</label><input id="field-' . h($name)
        . '" name="' . h($name) . '" type="' . h($type) . '" value="' . h($value) . '" maxlength="' . $maxLength
        . '"' . ($required ? ' required' : '') . '>';
    if ($help !== '') {
        echo '<span class="admin-help">' . h($help) . '</span>';
    }
    echo '</div>';
}

function admin_textarea_field(
    string $name,
    string $label,
    string $value = '',
    bool $required = false,
    string $help = '',
    int $maxLength = 20000,
    bool $fullWidth = false
): void {
    echo '<div class="admin-field' . ($fullWidth ? ' admin-field-full' : '') . '"><label for="field-' . h($name)
        . '">' . h($label) . ($required ? ' <span aria-hidden="true">*</span>' : '') . '</label><textarea id="field-'
        . h($name) . '" name="' . h($name) . '" maxlength="' . $maxLength . '"' . ($required ? ' required' : '') . '>'
        . h($value) . '</textarea>';
    if ($help !== '') {
        echo '<span class="admin-help">' . h($help) . '</span>';
    }
    echo '</div>';
}

/**
 * @param array<string, string> $options
 */
function admin_select_field(
    string $name,
    string $label,
    string $selected,
    array $options,
    bool $required = true,
    bool $fullWidth = false
): void {
    echo '<div class="admin-field' . ($fullWidth ? ' admin-field-full' : '') . '"><label for="field-' . h($name)
        . '">' . h($label) . ($required ? ' <span aria-hidden="true">*</span>' : '') . '</label><select id="field-'
        . h($name) . '" name="' . h($name) . '"' . ($required ? ' required' : '') . '>';
    foreach ($options as $value => $optionLabel) {
        echo '<option value="' . h($value) . '"' . ($selected === $value ? ' selected' : '') . '>'
            . h($optionLabel) . '</option>';
    }
    echo '</select></div>';
}

function admin_form_action(string $module, string $action, ?array $record): string
{
    $path = admin_module_path($module, $action);
    if ($action === 'edit' && isset($record['id'])) {
        return url($path . '?id=' . (int) $record['id']);
    }
    return url($path);
}

function admin_render_form(PDO $connection, string $module, string $action, ?array $record): void
{
    $isCreate = $action === 'create' || $action === 'upload';
    $scope = $module . ':' . $action;
    $oldValues = admin_take_old_values($scope);
    $heading = admin_page_title($module, $action);
    $listModule = $module === 'gallery' ? 'gallery' : $module;
    echo '<div class="admin-page-heading"><div><h1>' . h($heading) . '</h1><p>'
        . h(admin_form_description($module)) . '</p></div><a class="button button-outline" href="'
        . h(url(admin_module_path($listModule, 'index'))) . '">Cancel</a></div>';

    if ($module === 'services') {
        admin_render_service_form($record ?? [], $oldValues, $action);
    } elseif ($module === 'projects') {
        admin_render_project_form($connection, $record ?? [], $oldValues, $action);
    } elseif ($module === 'gallery') {
        admin_render_gallery_form($connection, $oldValues);
    } elseif ($module === 'testimonials') {
        admin_render_testimonial_form($record ?? [], $oldValues, $action);
    } elseif ($module === 'users') {
        admin_render_user_form($record ?? [], $oldValues, $action);
    }
}

function admin_form_description(string $module): string
{
    $descriptions = [
        'services' => 'Enter accurate service information and choose whether it is visible on the public website.',
        'projects' => 'Enter project details and manage its cover and supporting images.',
        'gallery' => 'Upload verified image files and provide useful alternative text.',
        'testimonials' => 'Publish only genuine customer feedback that you are authorized to share.',
        'users' => 'Grant only the access required for the administrator’s work.',
    ];
    return $descriptions[$module] ?? '';
}

function admin_render_service_form(array $record, array $oldValues, string $action): void
{
    $id = $record['id'] ?? null;
    echo '<section class="admin-card"><form method="post" enctype="multipart/form-data" action="'
        . h(admin_form_action('services', $action, $record)) . '">' . csrf_field()
        . ($id !== null ? '<input type="hidden" name="id" value="' . (int) $id . '">' : '')
        . '<div class="admin-form-grid">';
    admin_input_field('name', 'Service name', admin_field_value($record, $oldValues, 'name'), 'text', true, '', 150);
    admin_input_field('slug', 'URL slug', admin_field_value($record, $oldValues, 'slug'), 'text', true, 'Lowercase letters, numbers, and hyphens.', 170);
    admin_textarea_field('summary', 'Short summary', admin_field_value($record, $oldValues, 'summary'), true, '', 500, true);
    admin_textarea_field('description', 'Full description', admin_field_value($record, $oldValues, 'description'), false, '', 20000, true);
    admin_textarea_field('key_activities', 'Key activities', admin_json_lines($record['key_activities'] ?? null, $oldValues['key_activities'] ?? null), false, 'Enter one activity per line.', 2000);
    admin_textarea_field('customer_benefits', 'Customer benefits', admin_json_lines($record['customer_benefits'] ?? null, $oldValues['customer_benefits'] ?? null), false, 'Enter one benefit per line.', 2000);
    admin_select_field('status', 'Publication status', admin_field_value($record, $oldValues, 'status', 'draft'), [
        'draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived',
    ]);
    admin_input_field('sort_order', 'Display order', admin_field_value($record, $oldValues, 'sort_order', '0'), 'number', false, 'Lower values appear first.', 7);
    echo '<div class="admin-field admin-field-full"><label for="field-image">Service image</label><input id="field-image" name="image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">'
        . '<span class="admin-help">JPG, PNG, or WebP, max 8 MB. Uploading a new image replaces the existing image.</span>';
    admin_current_image($record['image_path'] ?? null, 'Current service image');
    echo '</div></div><div class="admin-form-actions"><button class="button button-gold" type="submit">'
        . ($action === 'create' ? 'Create service' : 'Save changes') . '</button></div></form></section>';
}

function admin_render_project_form(PDO $connection, array $record, array $oldValues, string $action): void
{
    $services = $connection->query('SELECT id, name FROM services ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
    $serviceOptions = ['' => 'No linked service'];
    foreach ($services as $service) {
        $serviceOptions[(string) $service['id']] = (string) $service['name'];
    }
    $id = $record['id'] ?? null;
    echo '<section class="admin-card"><form method="post" enctype="multipart/form-data" action="'
        . h(admin_form_action('projects', $action, $record)) . '">' . csrf_field()
        . ($id !== null ? '<input type="hidden" name="id" value="' . (int) $id . '">' : '')
        . '<div class="admin-form-grid">';
    admin_input_field('title', 'Project title', admin_field_value($record, $oldValues, 'title'), 'text', true, '', 180);
    admin_input_field('slug', 'URL slug', admin_field_value($record, $oldValues, 'slug'), 'text', true, 'Lowercase letters, numbers, and hyphens.', 200);
    admin_select_field('service_id', 'Related service', admin_field_value($record, $oldValues, 'service_id'), $serviceOptions, false);
    admin_input_field('location', 'Location', admin_field_value($record, $oldValues, 'location'), 'text', false, '', 180);
    admin_textarea_field('summary', 'Short summary', admin_field_value($record, $oldValues, 'summary'), true, '', 500, true);
    admin_textarea_field('description', 'Full description', admin_field_value($record, $oldValues, 'description'), false, '', 20000, true);
    admin_input_field('started_on', 'Start date', admin_field_value($record, $oldValues, 'started_on'), 'date');
    admin_input_field('completed_on', 'Completion date', admin_field_value($record, $oldValues, 'completed_on'), 'date');
    admin_select_field('status', 'Publication status', admin_field_value($record, $oldValues, 'status', 'draft'), [
        'draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived',
    ]);
    echo '<div class="admin-field"><label for="field-cover_image">Cover image</label><input id="field-cover_image" name="cover_image" type="file" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">'
        . '<span class="admin-help">JPG, PNG, or WebP, max 8 MB.</span>';
    admin_current_image($record['cover_image_path'] ?? null, 'Current project cover');
    echo '</div><div class="admin-field"><label for="field-images">Additional project images</label><input id="field-images" name="images[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">'
        . '<span class="admin-help">Up to 12 images per upload request. Add alt text below for each new image.</span></div>';
    admin_input_field('image_alt_text', 'Alt text for new images', admin_field_value($record, $oldValues, 'image_alt_text'), 'text', false, '', 255);
    admin_input_field('image_caption', 'Caption for new images', admin_field_value($record, $oldValues, 'image_caption'), 'text', false, '', 500);
    echo '</div>';
    if ($id !== null) {
        $images = $connection->prepare('SELECT id, image_path, alt_text, caption FROM project_images WHERE project_id = :id ORDER BY sort_order, id');
        $images->execute(['id' => $id]);
        $rows = $images->fetchAll(PDO::FETCH_ASSOC);
        if ($rows !== []) {
            echo '<fieldset class="admin-card"><legend>Existing project images</legend><div class="admin-form-grid">';
            foreach ($rows as $image) {
                echo '<div class="admin-field admin-field-full admin-check-row">';
                admin_current_image($image['image_path'] ?? null, (string) ($image['alt_text'] ?? 'Project image'));
                echo '<label><input type="checkbox" name="remove_images[]" value="' . (int) $image['id'] . '"> Remove image: '
                    . h((string) ($image['alt_text'] ?? 'Project image')) . '</label></div>';
            }
            echo '</div></fieldset>';
        }
    }
    echo '<div class="admin-form-actions"><button class="button button-gold" type="submit">'
        . ($action === 'create' ? 'Create project' : 'Save changes') . '</button></div></form></section>';
}

function admin_render_gallery_form(PDO $connection, array $oldValues): void
{
    $projects = $connection->query('SELECT id, title FROM projects ORDER BY title')->fetchAll(PDO::FETCH_ASSOC);
    $services = $connection->query('SELECT id, name FROM services ORDER BY name')->fetchAll(PDO::FETCH_ASSOC);
    $projectOptions = ['' => 'No linked project'];
    foreach ($projects as $project) {
        $projectOptions[(string) $project['id']] = (string) $project['title'];
    }
    $serviceOptions = ['' => 'No linked service'];
    foreach ($services as $service) {
        $serviceOptions[(string) $service['id']] = (string) $service['name'];
    }
    echo '<section class="admin-card"><form method="post" enctype="multipart/form-data" action="'
        . h(admin_form_action('gallery', 'upload', null)) . '">' . csrf_field() . '<div class="admin-form-grid">'
        . '<div class="admin-field admin-field-full"><label for="field-images">Images <span aria-hidden="true">*</span></label>'
        . '<input id="field-images" name="images[]" type="file" multiple required accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">'
        . '<span class="admin-help">JPG, PNG, or WebP. Maximum 8 MB per image and 12 images per upload.</span></div>';
    admin_input_field('alt_text', 'Alternative text', admin_field_value([], $oldValues, 'alt_text'), 'text', true, 'Describe what each uploaded image shows.', 255);
    admin_input_field('caption', 'Caption', admin_field_value([], $oldValues, 'caption'), 'text', false, '', 500);
    admin_select_field('project_id', 'Related project', admin_field_value([], $oldValues, 'project_id'), $projectOptions, false);
    admin_select_field('service_id', 'Related service', admin_field_value([], $oldValues, 'service_id'), $serviceOptions, false);
    admin_select_field('status', 'Publication status', admin_field_value([], $oldValues, 'status', 'draft'), [
        'draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived',
    ]);
    echo '</div><div class="admin-form-actions"><button class="button button-gold" type="submit">Upload images</button></div></form></section>';
}

function admin_render_testimonial_form(array $record, array $oldValues, string $action): void
{
    $id = $record['id'] ?? null;
    $ratingOptions = ['' => 'Not provided'];
    for ($rating = 1; $rating <= 5; $rating++) {
        $ratingOptions[(string) $rating] = $rating . ' / 5';
    }
    echo '<section class="admin-card"><form method="post" action="' . h(admin_form_action('testimonials', $action, $record))
        . '">' . csrf_field() . ($id !== null ? '<input type="hidden" name="id" value="' . (int) $id . '">' : '')
        . '<div class="admin-form-grid">';
    admin_input_field('customer_name', 'Client name', admin_field_value($record, $oldValues, 'customer_name'), 'text', true, '', 150);
    admin_input_field('role_or_company', 'Role or company', admin_field_value($record, $oldValues, 'role_or_company'), 'text', false, '', 180);
    admin_textarea_field('quote', 'Testimonial', admin_field_value($record, $oldValues, 'quote'), true, '', 10000, true);
    admin_select_field('rating', 'Rating', admin_field_value($record, $oldValues, 'rating'), $ratingOptions, false);
    admin_select_field('status', 'Publication status', admin_field_value($record, $oldValues, 'status', 'pending'), [
        'pending' => 'Pending', 'published' => 'Published', 'hidden' => 'Hidden',
    ]);
    admin_input_field('sort_order', 'Display order', admin_field_value($record, $oldValues, 'sort_order', '0'), 'number', false, '', 7);
    $namePublic = ($oldValues['name_public'] ?? (string) ($record['name_public'] ?? '0')) === '1';
    echo '<label class="admin-check-row admin-field-full"><input type="checkbox" name="name_public" value="1"'
        . ($namePublic ? ' checked' : '') . '> Client has agreed to have their name displayed publicly.</label>'
        . '</div><div class="admin-form-actions"><button class="button button-gold" type="submit">'
        . ($action === 'create' ? 'Add testimonial' : 'Save changes') . '</button></div></form></section>';
}

function admin_render_user_form(array $record, array $oldValues, string $action): void
{
    $id = $record['id'] ?? null;
    $roleOptions = [
        'editor' => 'Editor — content modules',
        'admin' => 'Admin — content, enquiries, and settings',
        'super_admin' => 'Super admin — all permissions',
    ];
    echo '<section class="admin-card"><form method="post" action="' . h(admin_form_action('users', $action, $record)) . '">'
        . csrf_field() . ($id !== null ? '<input type="hidden" name="id" value="' . (int) $id . '">' : '')
        . '<div class="admin-form-grid">';
    admin_input_field('name', 'Full name', admin_field_value($record, $oldValues, 'name'), 'text', true, '', 120);
    admin_input_field('email', 'Email address', admin_field_value($record, $oldValues, 'email'), 'email', true, '', 190);
    admin_select_field('role', 'Role', admin_field_value($record, $oldValues, 'role', 'admin'), $roleOptions);
    admin_select_field('status', 'Account status', admin_field_value($record, $oldValues, 'status', 'active'), [
        'active' => 'Active', 'disabled' => 'Disabled',
    ]);
    admin_input_field('password', $action === 'create' ? 'Initial password' : 'New password (optional)', '', 'password', $action === 'create',
        $action === 'create' ? 'At least 12 characters; use a unique passphrase.' : 'Leave empty to keep the current password.', 72);
    echo '</div><div class="admin-form-actions"><button class="button button-gold" type="submit">'
        . ($action === 'create' ? 'Create administrator' : 'Save changes') . '</button></div></form></section>';
}

function admin_render_settings(PDO $connection, string $section): void
{
    $settings = AdminManager::settings($connection);
    $oldValues = admin_take_old_values('settings:' . $section);
    $titles = [
        'general' => 'General settings',
        'contact' => 'Contact settings',
        'social' => 'Social media profiles',
    ];
    $sections = [
        'general' => [
            ['company_name', 'Website name', 'Zetu Build Solutions', 150],
            ['company_tagline', 'Tagline', 'Building With Integrity', 180],
            ['site_description', 'Website description', 'Construction company in Gatundu, Kiambu County, Kenya.', 500],
            ['company_location', 'Business location', 'Gatundu, Kiambu County, Kenya', 180],
        ],
        'contact' => [
            ['company_email', 'Contact email', '', 190],
            ['company_phone', 'Telephone', COMPANY_PHONE, 40],
            ['company_whatsapp', 'WhatsApp telephone', COMPANY_WHATSAPP, 40],
            ['company_address', 'Physical address', COMPANY_LOCATION, 255],
        ],
        'social' => [
            ['facebook_url', 'Facebook profile URL', '', 255],
            ['instagram_url', 'Instagram profile URL', '', 255],
            ['linkedin_url', 'LinkedIn profile URL', '', 255],
            ['youtube_url', 'YouTube profile URL', '', 255],
            ['tiktok_url', 'TikTok profile URL', '', 255],
            ['x_url', 'X profile URL', '', 255],
        ],
    ];
    echo '<div class="admin-page-heading"><div><h1>' . h($titles[$section] ?? 'Settings') . '</h1>'
        . '<p>Changes are saved to the database and applied to the public website.</p></div><nav class="admin-actions" aria-label="Settings sections">';
    foreach ($titles as $key => $title) {
        echo '<a class="button ' . ($key === $section ? 'button-gold' : 'button-outline') . '" href="'
            . h(url('admin/pages/settings/' . $key . '.php')) . '">' . h($title) . '</a>';
    }
    echo '</nav></div><section class="admin-card"><form method="post" action="'
        . h(url('admin/pages/settings/' . $section . '.php')) . '">' . csrf_field() . '<div class="admin-form-grid">';
    foreach ($sections[$section] as [$key, $label, $default, $maximum]) {
        $type = match ($key) {
            'company_email' => 'email',
            'company_phone', 'company_whatsapp' => 'tel',
            'facebook_url', 'instagram_url', 'linkedin_url', 'youtube_url', 'tiktok_url', 'x_url' => 'url',
            default => 'text',
        };
        $value = $oldValues[$key] ?? $settings[$key] ?? $default;
        admin_input_field(
            $key,
            $label,
            (string) $value,
            $type,
            $section !== 'social' && $key !== 'company_email',
            '',
            $maximum
        );
    }
    echo '</div><div class="admin-form-actions"><button class="button button-gold" type="submit">Save settings</button></div></form></section>';
}

function admin_json_lines(mixed $json, ?string $oldValue = null): string
{
    if ($oldValue !== null) {
        return $oldValue;
    }
    if (!is_string($json) || $json === '') {
        return '';
    }
    try {
        $values = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException) {
        return '';
    }
    return is_array($values)
        ? implode(PHP_EOL, array_map(static fn ($value): string => is_scalar($value) ? (string) $value : '', $values))
        : '';
}

function admin_current_image(mixed $path, string $alt): void
{
    $localPath = is_string($path) ? local_asset_path($path) : null;
    if ($localPath !== null) {
        echo '<p><img class="admin-thumb" src="' . h(asset_url($localPath)) . '" alt="' . h($alt) . '"></p>';
    } elseif (is_string($path) && $path !== '') {
        echo '<p class="admin-help">The existing image file is missing.</p>';
    }
}
