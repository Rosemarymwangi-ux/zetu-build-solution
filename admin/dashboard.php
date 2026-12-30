<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/admin-auth.php';
require_admin_page('dashboard.view');

http_response_code(501);
header('Content-Type: text/plain; charset=UTF-8');
exit('Dashboard UI is not part of Phase 1.');
