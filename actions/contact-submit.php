<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/classes/Enquiry.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/flash-messages.php';
require_once dirname(__DIR__) . '/includes/form-helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$contactPage = 'contact.php';
$oldValuesKey = '_old_contact';
$connection = null;
$attemptAllowed = false;
if (!verify_csrf_token(is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : null)) {
    set_flash_message('error', 'Your form session expired. Please review the form and submit it again.');
    form_redirect($contactPage);
}

try {
    $connection = Database::getInstance()->getConnection();
    $attemptAllowed = form_submission_attempt_allowed(
        $connection,
        'contact',
        '_contact_attempts',
        5,
        600
    );
} catch (RuntimeException $exception) {
    error_log('Contact form rate limiting could not be applied: ' . $exception->getMessage());
    set_flash_message('error', 'We could not process your enquiry right now. Please try again later.');
    form_redirect($contactPage);
}

if (!($connection instanceof PDO)) {
    error_log('Contact form database connection was not established.');
    set_flash_message('error', 'We could not process your enquiry right now. Please try again later.');
    form_redirect($contactPage);
}

if (!$attemptAllowed) {
    set_flash_message('error', 'Too many form attempts. Please wait a few minutes or contact ZBS directly.');
    form_redirect($contactPage);
}

if (
    isset($_POST['website']) && !is_string($_POST['website'])
    || form_input_text($_POST, 'website') !== ''
) {
    set_flash_message('error', 'We could not process this submission. Please try again or contact ZBS directly.');
    form_redirect($contactPage);
}

$values = [
    'name' => form_input_text($_POST, 'name'),
    'email' => form_input_text($_POST, 'email'),
    'phone' => form_input_text($_POST, 'phone'),
    'subject' => form_input_text($_POST, 'subject'),
    'message' => form_input_text($_POST, 'message'),
];

$errors = [];
foreach ([
    'name' => ['Full name', 150],
    'email' => ['Email address', 190],
    'subject' => ['Subject', 200],
    'message' => ['Message', 5000],
] as $field => [$label, $maximumLength]) {
    $length = form_text_length($values[$field]);
    if ($length === null || $length > $maximumLength) {
        $errors[] = $label . ' is too long or contains invalid text.';
    } elseif ($values[$field] === '') {
        $errors[] = $label . ' is required.';
    }
}

if ($values['email'] !== '' && filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
    $errors[] = 'Enter a valid email address.';
}

if ($values['phone'] !== '') {
    $phoneDigits = preg_replace('/\D+/', '', $values['phone']) ?? '';
    if (
        form_text_length($values['phone']) > 40
        || preg_match('/^\+?[0-9 .()\-]+$/D', $values['phone']) !== 1
        || strlen($phoneDigits) < 7
        || strlen($phoneDigits) > 15
    ) {
        $errors[] = 'Enter a valid telephone number.';
    }
}

foreach (['name', 'email', 'subject'] as $singleLineField) {
    if (preg_match('/[\r\n]/', $values[$singleLineField]) === 1) {
        $errors[] = 'Names, email addresses and subjects must each fit on one line.';
        break;
    }
}

$successRateLimited = true;
try {
    $successRateLimited = form_submission_is_rate_limited(
        $connection,
        'contact',
        '_last_contact_submission',
        30
    );
} catch (RuntimeException $exception) {
    error_log('Contact form cooldown could not be checked: ' . $exception->getMessage());
    form_preserve_values($oldValuesKey, $values);
    set_flash_message('error', 'We could not process your enquiry right now. Please try again later.');
    form_redirect($contactPage);
}

if ($successRateLimited) {
    form_preserve_values($oldValuesKey, $values);
    set_flash_message('error', 'Please wait a short time before sending another enquiry.');
    form_redirect($contactPage);
}

if ($errors !== []) {
    form_preserve_values($oldValuesKey, $values);
    set_flash_message('error', 'Please review your enquiry: ' . implode(' ', $errors));
    form_redirect($contactPage);
}

try {
    $connection->beginTransaction();
    Enquiry::create($connection, [
        'name' => $values['name'],
        'email' => $values['email'],
        'phone' => $values['phone'] !== '' ? $values['phone'] : null,
        'subject' => $values['subject'],
        'message' => $values['message'],
    ]);
    form_record_submission($connection, 'contact', '_last_contact_submission');
    $connection->commit();
} catch (RuntimeException $exception) {
    if ($connection->inTransaction()) {
        $connection->rollBack();
    }

    error_log('Contact enquiry could not be saved: ' . $exception->getMessage());
    form_preserve_values($oldValuesKey, $values);
    set_flash_message('error', 'We could not submit your enquiry right now. Please try again later or contact ZBS directly.');
    form_redirect($contactPage);
}

unset($_SESSION[$oldValuesKey]);
set_flash_message('success', 'Thank you. Your enquiry has been received.');
form_redirect($contactPage);