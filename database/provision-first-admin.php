<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit("Not found.\n");
}

require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/includes/auth.php';

function provision_prompt(string $message): string
{
    fwrite(STDOUT, $message);
    $input = fgets(STDIN);
    if ($input === false) {
        throw new RuntimeException('Unable to read the provisioning input.');
    }

    return trim($input);
}

function provision_secret(string $message): string
{
    fwrite(STDOUT, $message);

    if (DIRECTORY_SEPARATOR === '\\') {
        $command = 'powershell -NoProfile -Command "$password = Read-Host -AsSecureString; $pointer = [Runtime.InteropServices.Marshal]::SecureStringToBSTR($password); try { [Runtime.InteropServices.Marshal]::PtrToStringBSTR($pointer) } finally { [Runtime.InteropServices.Marshal]::ZeroFreeBSTR($pointer) }"';
        $process = proc_open(
            $command,
            [
                0 => STDIN,
                1 => ['pipe', 'w'],
                2 => STDERR,
            ],
            $pipes
        );
        if (!is_resource($process)) {
            throw new RuntimeException('Unable to start secure password input.');
        }
        $password = stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        $status = proc_close($process);
        fwrite(STDOUT, PHP_EOL);
        if ($status !== 0 || !is_string($password)) {
            throw new RuntimeException('Secure password input failed.');
        }

        return rtrim($password, "\r\n");
    }

    $stty = shell_exec('stty -g 2>/dev/null');
    if (!is_string($stty) || trim($stty) === '') {
        throw new RuntimeException('A TTY is required for hidden password input.');
    }

    try {
        exec('stty -echo');
        $password = fgets(STDIN);
    } finally {
        exec('stty ' . escapeshellarg(trim($stty)));
        fwrite(STDOUT, PHP_EOL);
    }
    if ($password === false) {
        throw new RuntimeException('Unable to read the provisioning password.');
    }

    return rtrim($password, "\r\n");
}

if (!defined('APP_KEY') || strlen(APP_KEY) < 32) {
    fwrite(STDERR, "APP_KEY must contain at least 32 characters before provisioning.\n");
    exit(1);
}

try {
    $name = provision_prompt('Administrator name: ');
    if ($name === '' || mb_strlen($name, 'UTF-8') > 120) {
        throw new InvalidArgumentException('Name must contain 1 to 120 characters.');
    }

    $email = strtolower(provision_prompt('Administrator email: '));
    if (strlen($email) > 190 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        throw new InvalidArgumentException('Enter a valid email address of at most 190 characters.');
    }

    $password = provision_secret('Password (12-72 bytes): ');
    $confirmation = provision_secret('Confirm password: ');
    if (strlen($password) < 12 || strlen($password) > ADMIN_PASSWORD_MAX_BYTES) {
        throw new InvalidArgumentException('Password must contain 12 to 72 bytes.');
    }
    if (!hash_equals($password, $confirmation)) {
        throw new InvalidArgumentException('Passwords do not match.');
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if (!is_string($passwordHash)) {
        throw new RuntimeException('The administrator password could not be hashed.');
    }
    unset($password, $confirmation);

    $connection = Database::getInstance()->getConnection();
    $lock = $connection->prepare('SELECT GET_LOCK(:lock_name, 10)');
    $lockName = 'zbs:first-super-admin';
    $lock->execute(['lock_name' => $lockName]);
    if ((int) $lock->fetchColumn() !== 1) {
        throw new RuntimeException('Another provisioning process is running; try again later.');
    }

    try {
        $connection->beginTransaction();
        $existingSuperAdmin = $connection->query(
            "SELECT id FROM admins WHERE role = 'super_admin' LIMIT 1 FOR UPDATE"
        )->fetchColumn();
        if ($existingSuperAdmin !== false) {
            throw new RuntimeException('A super administrator already exists; provisioning is disabled.');
        }

        $existingEmail = $connection->prepare('SELECT id FROM admins WHERE email = :email LIMIT 1');
        $existingEmail->execute(['email' => $email]);
        if ($existingEmail->fetchColumn() !== false) {
            throw new RuntimeException('An administrator with that email already exists.');
        }

        $insert = $connection->prepare(
            'INSERT INTO admins (name, email, password_hash, role, status)
             VALUES (:name, :email, :password_hash, :role, :status)'
        );
        $insert->execute([
            'name' => $name,
            'email' => $email,
            'password_hash' => $passwordHash,
            'role' => 'super_admin',
            'status' => 'active',
        ]);
        $adminId = (int) $connection->lastInsertId();
        log_admin_auth_event($connection, 'admin_provisioned', $adminId, $email);
        $connection->commit();
    } catch (Throwable $exception) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $exception;
    } finally {
        $releaseLock = $connection->prepare('SELECT RELEASE_LOCK(:lock_name)');
        $releaseLock->execute(['lock_name' => $lockName]);
    }

    fwrite(STDOUT, "Initial super administrator created successfully.\n");
    if (!@unlink(__FILE__)) {
        fwrite(STDERR, "Remove database/provision-first-admin.php manually now. It will also refuse to provision another super administrator.\n");
    } else {
        fwrite(STDOUT, "Provisioning script removed.\n");
    }
} catch (Throwable $exception) {
    error_log('First administrator provisioning failed: ' . $exception->getMessage());
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
