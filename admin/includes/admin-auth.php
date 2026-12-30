<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/includes/auth.php';

/**
 * Middleware for protected admin routes. Permission checks run on the server.
 *
 * @return array{id: int, name: string, email: string, role: string}
 */
function require_admin_page(string $permission = 'dashboard.view'): array
{
    return require_admin_permission($permission);
}
