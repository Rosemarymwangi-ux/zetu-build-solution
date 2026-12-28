<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

function set_flash_message(string $type, string $message): void
{
    $allowedTypes = ['success', 'error', 'warning', 'info'];
    if (!in_array($type, $allowedTypes, true)) {
        throw new InvalidArgumentException('Unsupported flash message type.');
    }

    start_secure_session();
    $_SESSION['_flash_messages'][] = ['type' => $type, 'message' => $message];
}

function get_flash_messages(): array
{
    start_secure_session();
    $messages = $_SESSION['_flash_messages'] ?? [];
    unset($_SESSION['_flash_messages']);

    return is_array($messages) ? $messages : [];
}

function render_flash_messages(): string
{
    $html = '';
    foreach (get_flash_messages() as $message) {
        if (!is_array($message) || !isset($message['type'], $message['message'])) {
            continue;
        }

        $type = in_array($message['type'], ['success', 'error', 'warning', 'info'], true)
            ? $message['type']
            : 'info';
        $role = $type === 'error' ? 'alert' : 'status';
        $html .= '<div class="flash-message flash-message--' . h($type) . '" role="' . $role . '">'
            . h((string) $message['message']) . '</div>';
    }

    return $html;
}