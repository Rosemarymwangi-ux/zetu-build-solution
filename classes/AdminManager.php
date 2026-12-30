<?php
declare(strict_types=1);

require_once __DIR__ . '/AdminUpload.php';

final class AdminManager
{
    private const PAGE_SIZE = 15;

    /**
     * @return array{counts: array<string, int>, projects: array<int, array<string, mixed>>, enquiries: array<int, array<string, mixed>>, quotes: array<int, array<string, mixed>>, activity: array<int, array<string, mixed>>}
     */
    public static function dashboard(PDO $connection, bool $includeRequests = true): array
    {
        $counts = [];
        foreach ([
            'projects' => 'projects',
            'services' => 'services',
            'enquiries' => 'enquiries',
            'quote_requests' => 'quote_requests',
            'testimonials' => 'testimonials',
            'gallery' => 'gallery',
        ] as $key => $table) {
            $counts[$key] = (int) $connection->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
        }

        return [
            'counts' => $counts,
            'projects' => $connection->query(
                'SELECT id, title, status, updated_at FROM projects ORDER BY updated_at DESC LIMIT 5'
            )->fetchAll(PDO::FETCH_ASSOC),
            'enquiries' => $includeRequests ? $connection->query(
                'SELECT id, name, subject, status, created_at FROM enquiries ORDER BY created_at DESC LIMIT 5'
            )->fetchAll(PDO::FETCH_ASSOC) : [],
            'quotes' => $includeRequests ? $connection->query(
                'SELECT id, name, project_type, status, created_at FROM quote_requests ORDER BY created_at DESC LIMIT 5'
            )->fetchAll(PDO::FETCH_ASSOC) : [],
            'activity' => $connection->query(
                'SELECT activity_logs.id, activity_logs.action, activity_logs.entity_type,
                        activity_logs.entity_id, activity_logs.created_at, admins.name AS admin_name
                 FROM activity_logs
                 LEFT JOIN admins ON admins.id = activity_logs.admin_id
                 ORDER BY activity_logs.created_at DESC
                 LIMIT 8'
            )->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    /**
     * @return array{rows: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public static function list(PDO $connection, string $entity, string $search, int $page): array
    {
        $specifications = [
            'services' => [
                'sql' => 'SELECT id, name, slug, summary, status, sort_order, updated_at FROM services',
                'search' => '(name LIKE :search OR slug LIKE :search OR summary LIKE :search)',
                'count_search' => '(name LIKE :search OR slug LIKE :search OR summary LIKE :search)',
                'order' => 'ORDER BY sort_order ASC, updated_at DESC',
            ],
            'projects' => [
                'sql' => 'SELECT projects.id, projects.title, projects.slug, projects.location, projects.status,
                                 projects.updated_at, services.name AS service_name
                          FROM projects LEFT JOIN services ON services.id = projects.service_id',
                'search' => '(title LIKE :search OR slug LIKE :search OR location LIKE :search)',
                'count_search' => '(title LIKE :search OR slug LIKE :search OR location LIKE :search)',
                'order' => 'ORDER BY projects.updated_at DESC',
            ],
            'gallery' => [
                'sql' => 'SELECT gallery.id, gallery.image_path, gallery.alt_text, gallery.caption, gallery.status,
                                 gallery.created_at, projects.title AS project_title, services.name AS service_name
                          FROM gallery
                          LEFT JOIN projects ON projects.id = gallery.project_id
                          LEFT JOIN services ON services.id = gallery.service_id',
                'search' => '(gallery.alt_text LIKE :search OR gallery.caption LIKE :search OR projects.title LIKE :search)',
                'count_search' => '(alt_text LIKE :search OR caption LIKE :search OR project_title LIKE :search)',
                'order' => 'ORDER BY gallery.sort_order ASC, gallery.created_at DESC',
            ],
            'testimonials' => [
                'sql' => 'SELECT id, customer_name, role_or_company, quote, rating, status, name_public, sort_order, updated_at
                          FROM testimonials',
                'search' => '(customer_name LIKE :search OR role_or_company LIKE :search OR quote LIKE :search)',
                'count_search' => '(customer_name LIKE :search OR role_or_company LIKE :search OR quote LIKE :search)',
                'order' => 'ORDER BY sort_order ASC, updated_at DESC',
            ],
            'enquiries' => [
                'sql' => 'SELECT id, name, email, phone, subject, message, status, created_at FROM enquiries',
                'search' => '(name LIKE :search OR email LIKE :search OR subject LIKE :search OR message LIKE :search)',
                'count_search' => '(name LIKE :search OR email LIKE :search OR subject LIKE :search OR message LIKE :search)',
                'order' => 'ORDER BY created_at DESC',
            ],
            'quotes' => [
                'sql' => 'SELECT quote_requests.id, quote_requests.name, quote_requests.email, quote_requests.phone,
                                 quote_requests.project_type, quote_requests.project_location, quote_requests.details,
                                 quote_requests.status,
                                 quote_requests.created_at, services.name AS service_name
                          FROM quote_requests
                          LEFT JOIN services ON services.id = quote_requests.service_id',
                'search' => '(quote_requests.name LIKE :search OR quote_requests.email LIKE :search
                              OR quote_requests.phone LIKE :search OR quote_requests.project_type LIKE :search
                              OR quote_requests.project_location LIKE :search OR quote_requests.details LIKE :search)',
                'count_search' => '(name LIKE :search OR email LIKE :search
                                    OR phone LIKE :search OR project_type LIKE :search
                                    OR project_location LIKE :search OR details LIKE :search)',
                'order' => 'ORDER BY quote_requests.created_at DESC',
            ],
            'users' => [
                'sql' => 'SELECT id, name, email, role, status, last_login_at, created_at FROM admins',
                'search' => '(name LIKE :search OR email LIKE :search OR role LIKE :search)',
                'count_search' => '(name LIKE :search OR email LIKE :search OR role LIKE :search)',
                'order' => 'ORDER BY created_at DESC',
            ],
        ];
        if (!isset($specifications[$entity])) {
            throw new InvalidArgumentException('Unsupported administration list.');
        }

        $specification = $specifications[$entity];
        $where = '';
        $countWhere = '';
        $parameters = [];
        if (trim($search) !== '') {
            $replaceSearchParameters = static function (string $condition) use (&$parameters, $search): string {
                $searchIndex = 0;
                return preg_replace_callback(
                    '/:search\b/',
                    static function () use (&$searchIndex, &$parameters, $search): string {
                        $name = 'search_' . $searchIndex++;
                        $parameters[$name] = '%' . trim($search) . '%';
                        return ':' . $name;
                    },
                    $condition
                ) ?? '';
            };
            $where = ' WHERE ' . $replaceSearchParameters($specification['search']);
            $countWhere = ' WHERE ' . $replaceSearchParameters($specification['count_search']);
        }

        $count = $connection->prepare(
            'SELECT COUNT(*) FROM (' . $specification['sql'] . ') AS records' . $countWhere
        );
        $count->execute($parameters);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * self::PAGE_SIZE;

        $statement = $connection->prepare(
            $specification['sql'] . $where . ' ' . $specification['order'] . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value, PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', self::PAGE_SIZE, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'rows' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function find(PDO $connection, string $entity, int $id): ?array
    {
        $queries = [
            'services' => 'SELECT * FROM services WHERE id = :id LIMIT 1',
            'projects' => 'SELECT * FROM projects WHERE id = :id LIMIT 1',
            'gallery' => 'SELECT * FROM gallery WHERE id = :id LIMIT 1',
            'testimonials' => 'SELECT * FROM testimonials WHERE id = :id LIMIT 1',
            'enquiries' => 'SELECT * FROM enquiries WHERE id = :id LIMIT 1',
            'quotes' => 'SELECT quote_requests.*, services.name AS service_name
                          FROM quote_requests LEFT JOIN services ON services.id = quote_requests.service_id
                          WHERE quote_requests.id = :id LIMIT 1',
            'users' => 'SELECT id, name, email, role, status, last_login_at, created_at
                        FROM admins WHERE id = :id LIMIT 1',
        ];
        if (!isset($queries[$entity])) {
            throw new InvalidArgumentException('Unsupported administration record.');
        }

        $statement = $connection->prepare($queries[$entity]);
        $statement->execute(['id' => $id]);
        $record = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($record) ? $record : null;
    }

    /**
     * @param array<string, mixed> $data
     * @param list<string> $uploads
     */
    public static function save(PDO $connection, string $entity, array $data, ?int $id, int $adminId, array $uploads = []): int
    {
        return match ($entity) {
            'services' => self::saveService($connection, $data, $id, $adminId, $uploads),
            'projects' => self::saveProject($connection, $data, $id, $adminId, $uploads),
            'gallery' => self::saveGallery($connection, $data, $adminId, $uploads),
            'testimonials' => self::saveTestimonial($connection, $data, $id, $adminId),
            default => throw new InvalidArgumentException('This administration record cannot be saved here.'),
        };
    }

    public static function delete(PDO $connection, string $entity, int $id, int $adminId): void
    {
        $tableMap = [
            'services' => 'services',
            'projects' => 'projects',
            'gallery' => 'gallery',
            'testimonials' => 'testimonials',
            'enquiries' => 'enquiries',
            'quotes' => 'quote_requests',
        ];
        if (!isset($tableMap[$entity])) {
            throw new InvalidArgumentException('This record cannot be deleted here.');
        }

        $paths = [];
        if ($entity === 'projects') {
            $record = self::find($connection, 'projects', $id);
            if ($record === null) {
                throw new RuntimeException('The project no longer exists.');
            }
            if (is_string($record['cover_image_path'] ?? null)) {
                $paths[] = $record['cover_image_path'];
            }
            $images = $connection->prepare('SELECT image_path FROM project_images WHERE project_id = :id');
            $images->execute(['id' => $id]);
            foreach ($images->fetchAll(PDO::FETCH_COLUMN) as $path) {
                if (is_string($path)) {
                    $paths[] = $path;
                }
            }
        } elseif ($entity === 'gallery') {
            $record = self::find($connection, 'gallery', $id);
            if ($record !== null && is_string($record['image_path'] ?? null)) {
                $paths[] = $record['image_path'];
            }
        } elseif ($entity === 'services') {
            $record = self::find($connection, 'services', $id);
            if ($record !== null && is_string($record['image_path'] ?? null)) {
                $paths[] = $record['image_path'];
            }
        }

        self::transaction($connection, function () use ($connection, $tableMap, $entity, $id, $adminId): void {
            $statement = $connection->prepare('DELETE FROM ' . $tableMap[$entity] . ' WHERE id = :id');
            $statement->execute(['id' => $id]);
            if ($statement->rowCount() !== 1) {
                throw new RuntimeException('The selected record no longer exists.');
            }
            self::logActivity($connection, $adminId, 'delete', $entity, $id);
        });

        self::removeUnusedFiles($connection, $paths);
    }

    public static function updateStatus(PDO $connection, string $entity, int $id, string $status, int $adminId): void
    {
        $allowedStatuses = [
            'enquiries' => ['new', 'in_progress', 'responded', 'closed', 'spam'],
            'quotes' => ['new', 'in_progress', 'quoted', 'accepted', 'declined', 'closed', 'spam'],
        ];
        if (!isset($allowedStatuses[$entity]) || !in_array($status, $allowedStatuses[$entity], true)) {
            throw new InvalidArgumentException('Choose a valid status.');
        }
        $table = $entity === 'quotes' ? 'quote_requests' : 'enquiries';

        self::transaction($connection, function () use ($connection, $table, $entity, $id, $status, $adminId): void {
            $statement = $connection->prepare('UPDATE ' . $table . ' SET status = :status WHERE id = :id');
            $statement->execute(['status' => $status, 'id' => $id]);
            if ($statement->rowCount() === 0 && self::find($connection, $entity, $id) === null) {
                throw new RuntimeException('The selected request no longer exists.');
            }
            self::logActivity($connection, $adminId, 'status_updated', $entity, $id, ['status' => $status]);
        });
    }

    /**
     * @return array<string, string>
     */
    public static function settings(PDO $connection): array
    {
        $statement = $connection->query('SELECT setting_key, setting_value FROM site_settings');
        $settings = [];
        foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (is_string($row['setting_key'] ?? null)) {
                $settings[$row['setting_key']] = is_string($row['setting_value'] ?? null)
                    ? $row['setting_value']
                    : '';
            }
        }
        return $settings;
    }

    /**
     * @param array<string, mixed> $values
     */
    public static function saveSettings(PDO $connection, string $section, array $values, int $adminId): void
    {
        $definitions = [
            'general' => [
                'company_name' => ['text', 'Company name', 150],
                'company_tagline' => ['text', 'Tagline', 180],
                'site_description' => ['text', 'Website description', 500],
                'company_location' => ['text', 'Business location', 180],
            ],
            'contact' => [
                'company_email' => ['email', 'Contact email', 190],
                'company_phone' => ['phone', 'Telephone', 40],
                'company_whatsapp' => ['phone', 'WhatsApp telephone', 40],
                'company_address' => ['text', 'Physical address', 255],
            ],
            'social' => [
                'facebook_url' => ['url', 'Facebook', 255],
                'instagram_url' => ['url', 'Instagram', 255],
                'linkedin_url' => ['url', 'LinkedIn', 255],
                'youtube_url' => ['url', 'YouTube', 255],
                'tiktok_url' => ['url', 'TikTok', 255],
                'x_url' => ['url', 'X', 255],
            ],
        ];
        if (!isset($definitions[$section])) {
            throw new InvalidArgumentException('Unsupported settings section.');
        }

        $validated = [];
        foreach ($definitions[$section] as $key => [$type, $label, $maximum]) {
            $value = self::requiredString(
                $values,
                $key,
                $label,
                $maximum,
                $type === 'url' || $key === 'company_email'
            );
            if ($type === 'email' && $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('Enter a valid contact email address.');
            }
            if ($type === 'phone' && $value !== '' && preg_match('/^[+0-9().\-\s]{7,40}$/D', $value) !== 1) {
                throw new InvalidArgumentException('Enter a valid telephone number.');
            }
            if ($type === 'url' && $value !== '') {
                $host = strtolower((string) parse_url($value, PHP_URL_HOST));
                $allowedHosts = [
                    'facebook_url' => ['facebook.com', 'www.facebook.com'],
                    'instagram_url' => ['instagram.com', 'www.instagram.com'],
                    'linkedin_url' => ['linkedin.com', 'www.linkedin.com'],
                    'youtube_url' => ['youtube.com', 'www.youtube.com', 'youtu.be'],
                    'tiktok_url' => ['tiktok.com', 'www.tiktok.com'],
                    'x_url' => ['x.com', 'www.x.com', 'twitter.com', 'www.twitter.com'],
                ];
                if (
                    filter_var($value, FILTER_VALIDATE_URL) === false
                    || strtolower((string) parse_url($value, PHP_URL_SCHEME)) !== 'https'
                    || !in_array($host, $allowedHosts[$key], true)
                    || trim((string) parse_url($value, PHP_URL_PATH), '/') === ''
                    || parse_url($value, PHP_URL_USER) !== null
                    || parse_url($value, PHP_URL_PASS) !== null
                    || parse_url($value, PHP_URL_QUERY) !== null
                    || parse_url($value, PHP_URL_FRAGMENT) !== null
                ) {
                    throw new InvalidArgumentException('Enter a valid HTTPS company profile URL for ' . $label . '.');
                }
            }
            $validated[$key] = ['value' => $value === '' ? null : $value, 'type' => $type];
        }

        self::transaction($connection, function () use ($connection, $validated, $adminId, $section): void {
            $statement = $connection->prepare(
                'INSERT INTO site_settings (setting_key, setting_value, setting_type)
                 VALUES (:setting_key, :setting_value, :setting_type)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_type = VALUES(setting_type)'
            );
            foreach ($validated as $key => $setting) {
                $statement->execute([
                    'setting_key' => $key,
                    'setting_value' => $setting['value'],
                    'setting_type' => $setting['type'],
                ]);
            }
            self::logActivity($connection, $adminId, 'settings_updated', $section, null);
        });
    }

    /**
     * @param array<string, mixed> $values
     */
    public static function saveUser(PDO $connection, array $values, ?int $id, int $adminId): int
    {
        $name = self::requiredString($values, 'name', 'Name', 120);
        $email = strtolower(self::requiredString($values, 'email', 'Email', 190));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }
        $role = self::enum($values, 'role', ['super_admin', 'admin', 'editor'], 'Role');
        $status = self::enum($values, 'status', ['active', 'disabled'], 'Status');
        $password = $values['password'] ?? '';
        if (!is_string($password)) {
            throw new InvalidArgumentException('The password value is invalid.');
        }
        if ($id === null && strlen($password) < 12) {
            throw new InvalidArgumentException('New administrator passwords must be at least 12 characters.');
        }
        if ($password !== '' && (strlen($password) < 12 || strlen($password) > ADMIN_PASSWORD_MAX_BYTES)) {
            throw new InvalidArgumentException('Passwords must contain 12 to 72 bytes.');
        }

        $existing = $id === null ? null : self::find($connection, 'users', $id);
        if ($id !== null && $existing === null) {
            throw new RuntimeException('The administrator no longer exists.');
        }
        if ($existing !== null && (int) $existing['id'] === $adminId && ($status !== 'active' || $role !== 'super_admin')) {
            throw new InvalidArgumentException('You cannot disable your own account or remove your super administrator role.');
        }

        $removingActiveSuperAdmin = $existing !== null
            && $existing['role'] === 'super_admin'
            && $existing['status'] === 'active'
            && ($role !== 'super_admin' || $status !== 'active');

        $newId = $id;
        $hash = null;
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            if (!is_string($hash)) {
                throw new RuntimeException('The administrator password could not be secured.');
            }
        }

        self::transaction($connection, function () use (
            $connection,
            $id,
            $name,
            $email,
            $role,
            $status,
            $hash,
            $adminId,
            $removingActiveSuperAdmin,
            &$newId
        ): void {
            if ($removingActiveSuperAdmin && $id !== null) {
                self::assertAnotherActiveSuperAdmin($connection, $id);
            }
            if ($id === null) {
                if ($hash === null) {
                    throw new RuntimeException('A password is required for a new administrator.');
                }
                $statement = $connection->prepare(
                    'INSERT INTO admins (name, email, password_hash, role, status)
                     VALUES (:name, :email, :password_hash, :role, :status)'
                );
                $statement->execute([
                    'name' => $name,
                    'email' => $email,
                    'password_hash' => $hash,
                    'role' => $role,
                    'status' => $status,
                ]);
                $newId = (int) $connection->lastInsertId();
                self::logActivity($connection, $adminId, 'created', 'admin', $newId);
                return;
            }

            $sql = 'UPDATE admins SET name = :name, email = :email, role = :role, status = :status';
            $parameters = ['name' => $name, 'email' => $email, 'role' => $role, 'status' => $status, 'id' => $id];
            if ($hash !== null) {
                $sql .= ', password_hash = :password_hash';
                $parameters['password_hash'] = $hash;
            }
            $statement = $connection->prepare($sql . ' WHERE id = :id');
            $statement->execute($parameters);
            self::logActivity($connection, $adminId, 'updated', 'admin', $id);
            $newId = $id;
        });

        return (int) $newId;
    }

    private static function saveService(PDO $connection, array $data, ?int $id, int $adminId, array $uploads): int
    {
        if (count($uploads) > 1) {
            throw new InvalidArgumentException('Upload no more than one service image.');
        }
        $name = self::requiredString($data, 'name', 'Service name', 150);
        $slug = self::slug(self::requiredString($data, 'slug', 'Service slug', 170));
        $summary = self::requiredString($data, 'summary', 'Summary', 500);
        $description = self::optionalString($data, 'description', 20000);
        $activities = self::jsonLines($data, 'key_activities', 2000);
        $benefits = self::jsonLines($data, 'customer_benefits', 2000);
        $status = self::enum($data, 'status', ['draft', 'published', 'archived'], 'Status');
        $sortOrder = self::unsignedInt($data, 'sort_order', 0, 1000000);

        $existing = $id === null ? null : self::find($connection, 'services', $id);
        if ($id !== null && $existing === null) {
            throw new RuntimeException('The service no longer exists.');
        }
        $imagePath = $uploads[0] ?? ($existing['image_path'] ?? null);

        self::transaction($connection, function () use (
            $connection, $adminId, $name, $slug, $summary, $description, $activities,
            $benefits, $status, $sortOrder, $imagePath, &$id
        ): void {
            if ($id === null) {
                $statement = $connection->prepare(
                    'INSERT INTO services
                        (name, slug, summary, description, key_activities, customer_benefits, image_path, status, sort_order)
                     VALUES
                        (:name, :slug, :summary, :description, :key_activities, :customer_benefits, :image_path, :status, :sort_order)'
                );
                $statement->execute(self::serviceParameters(
                    $name, $slug, $summary, $description, $activities, $benefits, $imagePath, $status, $sortOrder
                ));
                $id = (int) $connection->lastInsertId();
                self::logActivity($connection, $adminId, 'created', 'service', $id);
                return;
            }

            $statement = $connection->prepare(
                'UPDATE services SET name = :name, slug = :slug, summary = :summary, description = :description,
                    key_activities = :key_activities, customer_benefits = :customer_benefits,
                    image_path = :image_path, status = :status, sort_order = :sort_order WHERE id = :id'
            );
            $parameters = self::serviceParameters(
                $name, $slug, $summary, $description, $activities, $benefits, $imagePath, $status, $sortOrder
            );
            $parameters['id'] = $id;
            $statement->execute($parameters);
            self::logActivity($connection, $adminId, 'updated', 'service', $id);
        });

        if (isset($existing['image_path']) && $existing['image_path'] !== $imagePath) {
            self::removeUnusedFiles($connection, [(string) $existing['image_path']]);
        }
        return (int) $id;
    }

    private static function saveProject(PDO $connection, array $data, ?int $id, int $adminId, array $uploads): int
    {
        $title = self::requiredString($data, 'title', 'Project title', 180);
        $slug = self::slug(self::requiredString($data, 'slug', 'Project slug', 200));
        $summary = self::requiredString($data, 'summary', 'Summary', 500);
        $description = self::optionalString($data, 'description', 20000);
        $location = self::optionalString($data, 'location', 180);
        $serviceId = self::nullablePositiveInt($data, 'service_id');
        if ($serviceId !== null && self::find($connection, 'services', $serviceId) === null) {
            throw new InvalidArgumentException('Select a service that still exists.');
        }
        $startedOn = self::dateValue($data, 'started_on');
        $completedOn = self::dateValue($data, 'completed_on');
        if ($startedOn !== null && $completedOn !== null && $completedOn < $startedOn) {
            throw new InvalidArgumentException('The completion date cannot be before the start date.');
        }
        $status = self::enum($data, 'status', ['draft', 'published', 'archived'], 'Status');
        $existing = $id === null ? null : self::find($connection, 'projects', $id);
        if ($id !== null && $existing === null) {
            throw new RuntimeException('The project no longer exists.');
        }

        $coverPath = $existing['cover_image_path'] ?? null;
        $newCover = $data['_cover_path'] ?? null;
        if (is_string($newCover) && $newCover !== '') {
            $coverPath = $newCover;
        }
        $removeIds = self::positiveIntList($data['remove_images'] ?? []);
        $removedPaths = [];
        $created = $id === null;

        self::transaction($connection, function () use (
            $connection, $adminId, $title, $slug, $summary, $description, $location, $serviceId,
            $startedOn, $completedOn, $coverPath, $status, $uploads, $removeIds, $data, &$id, &$removedPaths, $created
        ): void {
            if ($id === null) {
                $statement = $connection->prepare(
                    'INSERT INTO projects
                        (service_id, title, slug, summary, description, location, started_on, completed_on, cover_image_path, status)
                     VALUES
                        (:service_id, :title, :slug, :summary, :description, :location, :started_on, :completed_on, :cover_image_path, :status)'
                );
                $statement->execute([
                    'service_id' => $serviceId, 'title' => $title, 'slug' => $slug, 'summary' => $summary,
                    'description' => $description, 'location' => $location, 'started_on' => $startedOn,
                    'completed_on' => $completedOn, 'cover_image_path' => $coverPath, 'status' => $status,
                ]);
                $id = (int) $connection->lastInsertId();
            } else {
                $statement = $connection->prepare(
                    'UPDATE projects SET service_id = :service_id, title = :title, slug = :slug, summary = :summary,
                        description = :description, location = :location, started_on = :started_on,
                        completed_on = :completed_on, cover_image_path = :cover_image_path, status = :status
                     WHERE id = :id'
                );
                $statement->execute([
                    'service_id' => $serviceId, 'title' => $title, 'slug' => $slug, 'summary' => $summary,
                    'description' => $description, 'location' => $location, 'started_on' => $startedOn,
                    'completed_on' => $completedOn, 'cover_image_path' => $coverPath, 'status' => $status,
                    'id' => $id,
                ]);
            }

            if ($removeIds !== []) {
                $select = $connection->prepare(
                    'SELECT id, image_path FROM project_images WHERE project_id = :project_id AND id = :image_id'
                );
                $delete = $connection->prepare(
                    'DELETE FROM project_images WHERE project_id = :project_id AND id = :image_id'
                );
                foreach ($removeIds as $imageId) {
                    $select->execute(['project_id' => $id, 'image_id' => $imageId]);
                    $image = $select->fetch(PDO::FETCH_ASSOC);
                    if (!is_array($image)) {
                        throw new InvalidArgumentException('One selected project image does not belong to this project.');
                    }
                    $delete->execute(['project_id' => $id, 'image_id' => $imageId]);
                    $removedPaths[] = (string) $image['image_path'];
                }
            }

            if ($uploads !== []) {
                $order = $connection->prepare(
                    'SELECT COALESCE(MAX(sort_order), 0) FROM project_images WHERE project_id = :project_id'
                );
                $order->execute(['project_id' => $id]);
                $sortOrder = (int) $order->fetchColumn();
                $insert = $connection->prepare(
                    'INSERT INTO project_images (project_id, image_path, alt_text, caption, sort_order)
                     VALUES (:project_id, :image_path, :alt_text, :caption, :sort_order)'
                );
                $altText = self::requiredString($data, 'image_alt_text', 'Project image alt text', 255);
                $caption = self::optionalString($data, 'image_caption', 500);
                foreach ($uploads as $path) {
                    $insert->execute([
                        'project_id' => $id,
                        'image_path' => $path,
                        'alt_text' => $altText,
                        'caption' => $caption,
                        'sort_order' => ++$sortOrder,
                    ]);
                }
            }

            self::logActivity($connection, $adminId, $created ? 'created' : 'updated', 'project', $id);
        });

        self::removeUnusedFiles($connection, $removedPaths);
        if (isset($existing['cover_image_path']) && $existing['cover_image_path'] !== $coverPath) {
            self::removeUnusedFiles($connection, [(string) $existing['cover_image_path']]);
        }
        return (int) $id;
    }

    private static function saveGallery(PDO $connection, array $data, int $adminId, array $uploads): int
    {
        if ($uploads === []) {
            throw new InvalidArgumentException('Choose at least one image to upload.');
        }
        $altText = self::requiredString($data, 'alt_text', 'Image alternative text', 255);
        $caption = self::optionalString($data, 'caption', 500);
        $projectId = self::nullablePositiveInt($data, 'project_id');
        $serviceId = self::nullablePositiveInt($data, 'service_id');
        if ($projectId !== null && self::find($connection, 'projects', $projectId) === null) {
            throw new InvalidArgumentException('Select a project that still exists.');
        }
        if ($serviceId !== null && self::find($connection, 'services', $serviceId) === null) {
            throw new InvalidArgumentException('Select a service that still exists.');
        }
        $status = self::enum($data, 'status', ['draft', 'published', 'archived'], 'Status');
        $lastId = 0;

        self::transaction($connection, function () use (
            $connection, $adminId, $uploads, $altText, $caption, $projectId, $serviceId, $status, &$lastId
        ): void {
            $order = $connection->query('SELECT COALESCE(MAX(sort_order), 0) FROM gallery');
            $sortOrder = (int) $order->fetchColumn();
            $statement = $connection->prepare(
                'INSERT INTO gallery (project_id, service_id, image_path, alt_text, caption, status, sort_order)
                 VALUES (:project_id, :service_id, :image_path, :alt_text, :caption, :status, :sort_order)'
            );
            foreach ($uploads as $path) {
                $statement->execute([
                    'project_id' => $projectId,
                    'service_id' => $serviceId,
                    'image_path' => $path,
                    'alt_text' => $altText,
                    'caption' => $caption,
                    'status' => $status,
                    'sort_order' => ++$sortOrder,
                ]);
                $lastId = (int) $connection->lastInsertId();
                self::logActivity($connection, $adminId, 'uploaded', 'gallery_image', $lastId);
            }
        });

        return $lastId;
    }

    private static function saveTestimonial(PDO $connection, array $data, ?int $id, int $adminId): int
    {
        $name = self::requiredString($data, 'customer_name', 'Client name', 150);
        $role = self::optionalString($data, 'role_or_company', 180);
        $quote = self::requiredString($data, 'quote', 'Testimonial', 10000);
        $ratingValue = $data['rating'] ?? '';
        if (!is_string($ratingValue) && !is_int($ratingValue)) {
            throw new InvalidArgumentException('Choose a valid rating.');
        }
        $ratingValue = (string) $ratingValue;
        $rating = $ratingValue === '' ? null : filter_var($ratingValue, FILTER_VALIDATE_INT);
        if ($rating !== null && ($rating === false || $rating < 1 || $rating > 5)) {
            throw new InvalidArgumentException('Rating must be between 1 and 5.');
        }
        $status = self::enum($data, 'status', ['pending', 'published', 'hidden'], 'Status');
        $namePublic = isset($data['name_public']) && (string) $data['name_public'] === '1' ? 1 : 0;
        $sortOrder = self::unsignedInt($data, 'sort_order', 0, 1000000);
        $existing = $id === null ? null : self::find($connection, 'testimonials', $id);
        $created = $id === null;
        if ($id !== null && $existing === null) {
            throw new RuntimeException('The testimonial no longer exists.');
        }

        self::transaction($connection, function () use (
            $connection, $adminId, $name, $role, $quote, $rating, $status, $namePublic, $sortOrder, &$id, $created
        ): void {
            if ($id === null) {
                $statement = $connection->prepare(
                    'INSERT INTO testimonials
                        (customer_name, name_public, role_or_company, quote, rating, status, sort_order)
                     VALUES (:customer_name, :name_public, :role_or_company, :quote, :rating, :status, :sort_order)'
                );
                $statement->execute([
                    'customer_name' => $name, 'name_public' => $namePublic, 'role_or_company' => $role,
                    'quote' => $quote, 'rating' => $rating, 'status' => $status, 'sort_order' => $sortOrder,
                ]);
                $id = (int) $connection->lastInsertId();
            } else {
                $statement = $connection->prepare(
                    'UPDATE testimonials SET customer_name = :customer_name, name_public = :name_public,
                        role_or_company = :role_or_company, quote = :quote, rating = :rating,
                        status = :status, sort_order = :sort_order WHERE id = :id'
                );
                $statement->execute([
                    'customer_name' => $name, 'name_public' => $namePublic, 'role_or_company' => $role,
                    'quote' => $quote, 'rating' => $rating, 'status' => $status, 'sort_order' => $sortOrder,
                    'id' => $id,
                ]);
            }
            self::logActivity($connection, $adminId, $created ? 'created' : 'updated', 'testimonial', $id);
        });
        return (int) $id;
    }

    private static function assertAnotherActiveSuperAdmin(PDO $connection, int $excludingId): void
    {
        $statement = $connection->prepare(
            "SELECT id FROM admins WHERE role = 'super_admin' AND status = 'active' FOR UPDATE"
        );
        $statement->execute();
        $otherActiveSuperAdminExists = false;
        foreach ($statement->fetchAll(PDO::FETCH_COLUMN) as $superAdminId) {
            if ((int) $superAdminId !== $excludingId) {
                $otherActiveSuperAdminExists = true;
                break;
            }
        }
        if (!$otherActiveSuperAdminExists) {
            throw new InvalidArgumentException('Keep at least one other active super administrator.');
        }
    }

    /**
     * @param list<string> $paths
     */
    private static function removeUnusedFiles(PDO $connection, array $paths): void
    {
        $isReferenced = $connection->prepare(
            'SELECT
                (SELECT COUNT(*) FROM services WHERE image_path = :path1)
              + (SELECT COUNT(*) FROM projects WHERE cover_image_path = :path2)
              + (SELECT COUNT(*) FROM project_images WHERE image_path = :path3)
              + (SELECT COUNT(*) FROM gallery WHERE image_path = :path4)'
        );
        foreach (array_unique($paths) as $path) {
            $isReferenced->execute([
                'path1' => $path, 'path2' => $path, 'path3' => $path, 'path4' => $path,
            ]);
            if ((int) $isReferenced->fetchColumn() === 0) {
                AdminUpload::deleteStoredPath($path);
            }
        }
    }

    /**
     * @param callable(): void $callback
     */
    private static function transaction(PDO $connection, callable $callback): void
    {
        $connection->beginTransaction();
        try {
            $callback();
            $connection->commit();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * @param array<string, mixed> $details
     */
    private static function logActivity(
        PDO $connection,
        int $adminId,
        string $action,
        string $entity,
        ?int $entityId,
        array $details = []
    ): void {
        $address = $_SERVER['REMOTE_ADDR'] ?? null;
        $ipAddress = is_string($address) && filter_var($address, FILTER_VALIDATE_IP) !== false ? $address : null;
        $statement = $connection->prepare(
            'INSERT INTO activity_logs (admin_id, action, entity_type, entity_id, details, ip_address)
             VALUES (:admin_id, :action, :entity_type, :entity_id, :details, :ip_address)'
        );
        $statement->execute([
            'admin_id' => $adminId,
            'action' => $action,
            'entity_type' => $entity,
            'entity_id' => $entityId,
            'details' => $details === [] ? null : json_encode($details, JSON_THROW_ON_ERROR),
            'ip_address' => $ipAddress,
        ]);
    }

    private static function requiredString(
        array $data,
        string $key,
        string $label,
        int $maximum,
        bool $allowEmpty = false
    ): string {
        $value = $data[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException($label . ' is invalid.');
        }
        $value = trim($value);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ((!$allowEmpty && $value === '') || $length > $maximum) {
            throw new InvalidArgumentException(
                $value === '' ? $label . ' is required.' : $label . ' is too long.'
            );
        }
        return $value;
    }

    private static function optionalString(array $data, string $key, int $maximum): ?string
    {
        $value = self::requiredString($data, $key, $key, $maximum, true);
        return $value === '' ? null : $value;
    }

    /**
     * @param list<string> $allowed
     */
    private static function enum(array $data, string $key, array $allowed, string $label): string
    {
        $value = $data[$key] ?? null;
        if (!is_string($value) || !in_array($value, $allowed, true)) {
            throw new InvalidArgumentException('Choose a valid ' . strtolower($label) . '.');
        }
        return $value;
    }

    private static function slug(string $value): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
        $slug = trim($slug, '-');
        if ($slug === '' || strlen($slug) > 200) {
            throw new InvalidArgumentException('Use a slug containing English letters, numbers, and hyphens.');
        }
        return $slug;
    }

    private static function unsignedInt(array $data, string $key, int $default, int $maximum): int
    {
        $value = $data[$key] ?? (string) $default;
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => $maximum]]);
        if ($number === false) {
            throw new InvalidArgumentException('Enter a valid non-negative sort order.');
        }
        return $number;
    }

    private static function nullablePositiveInt(array $data, string $key): ?int
    {
        $value = $data[$key] ?? '';
        if (!is_string($value) && !is_int($value)) {
            throw new InvalidArgumentException('A selected related record is invalid.');
        }
        if ((string) $value === '') {
            return null;
        }
        $number = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($number === false) {
            throw new InvalidArgumentException('A selected related record is invalid.');
        }
        return $number;
    }

    private static function dateValue(array $data, string $key): ?string
    {
        $value = $data[$key] ?? '';
        if (!is_string($value)) {
            throw new InvalidArgumentException('Enter a valid project date.');
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $value
        ) {
            throw new InvalidArgumentException('Enter a valid project date.');
        }
        return $value;
    }

    private static function jsonLines(array $data, string $key, int $maximum): ?string
    {
        $value = self::optionalString($data, $key, $maximum);
        if ($value === null) {
            return null;
        }
        $items = array_values(array_filter(
            array_map('trim', preg_split('/\R/u', $value) ?: []),
            static fn (string $item): bool => $item !== ''
        ));
        return $items === [] ? null : json_encode($items, JSON_THROW_ON_ERROR);
    }

    /**
     * @param mixed $value
     * @return list<int>
     */
    private static function positiveIntList(mixed $value): array
    {
        if (!is_array($value)) {
            throw new InvalidArgumentException('The selected images are invalid.');
        }
        $ids = [];
        foreach ($value as $item) {
            $id = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) {
                throw new InvalidArgumentException('The selected images are invalid.');
            }
            $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    private static function serviceParameters(
        string $name,
        string $slug,
        string $summary,
        ?string $description,
        ?string $activities,
        ?string $benefits,
        ?string $imagePath,
        string $status,
        int $sortOrder
    ): array {
        return [
            'name' => $name,
            'slug' => $slug,
            'summary' => $summary,
            'description' => $description,
            'key_activities' => $activities,
            'customer_benefits' => $benefits,
            'image_path' => $imagePath,
            'status' => $status,
            'sort_order' => $sortOrder,
        ];
    }
}
