<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/classes/Database.php';
require_once dirname(__DIR__) . '/classes/QuoteRequest.php';
require_once dirname(__DIR__) . '/classes/Service.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/flash-messages.php';
require_once dirname(__DIR__) . '/includes/form-helpers.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    exit('Method not allowed.');
}

$quotePage = 'request-quote.php';
$oldValuesKey = '_old_quote';
if (!verify_csrf_token(is_string($_POST['_csrf_token'] ?? null) ? $_POST['_csrf_token'] : null)) {
    set_flash_message('error', 'Your form session expired. Please review the form and submit it again.');
    form_redirect($quotePage);
}

$connection = null;
$attemptAllowed = false;
try {
    $connection = Database::getInstance()->getConnection();
    $attemptAllowed = form_submission_attempt_allowed(
        $connection,
        'quote',
        '_quote_attempts',
        5,
        600
    );
} catch (RuntimeException $exception) {
    error_log('Quote form rate limiting could not be applied: ' . $exception->getMessage());
    set_flash_message('error', 'We could not process your request right now. Please try again later.');
    form_redirect($quotePage);
}

if (!($connection instanceof PDO)) {
    error_log('Quote form database connection was not established.');
    set_flash_message('error', 'We could not process your request right now. Please try again later.');
    form_redirect($quotePage);
}

if (!$attemptAllowed) {
    set_flash_message('error', 'Too many form attempts. Please wait a few minutes or contact ZBS directly.');
    form_redirect($quotePage);
}

if (
    isset($_POST['website']) && !is_string($_POST['website'])
    || form_input_text($_POST, 'website') !== ''
) {
    set_flash_message('error', 'We could not process this submission. Please try again or contact ZBS directly.');
    form_redirect($quotePage);
}

$values = [
    'name' => form_input_text($_POST, 'name'),
    'email' => form_input_text($_POST, 'email'),
    'phone' => form_input_text($_POST, 'phone'),
    'project_location' => form_input_text($_POST, 'project_location'),
    'service_id' => form_input_text($_POST, 'service_id'),
    'project_type' => form_input_text($_POST, 'project_type'),
    'budget' => form_input_text($_POST, 'budget'),
    'preferred_start_date' => form_input_text($_POST, 'preferred_start_date'),
    'project_description' => form_input_text($_POST, 'project_description'),
    'additional_requirements' => form_input_text($_POST, 'additional_requirements'),
];

$errors = [];
foreach ([
    'name' => ['Full name', 150],
    'email' => ['Email address', 190],
    'phone' => ['Phone number', 40],
    'project_location' => ['Project location', 180],
    'project_type' => ['Project type', 150],
    'project_description' => ['Project description', 5000],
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
        $errors[] = 'Enter a valid phone number.';
    }
}

foreach (['name', 'email', 'phone', 'project_location', 'project_type', 'budget', 'preferred_start_date'] as $singleLineField) {
    if (preg_match('/[\r\n]/', $values[$singleLineField]) === 1) {
        $errors[] = 'Single-line fields cannot contain line breaks.';
        break;
    }
}

$serviceId = filter_var($values['service_id'], FILTER_VALIDATE_INT);
if ($serviceId === false || $serviceId < 1) {
    $errors[] = 'Choose an available service.';
}

if ($values['budget'] !== '' && preg_match('/^\d{1,11}(?:\.\d{1,2})?$/D', $values['budget']) !== 1) {
    $errors[] = 'Enter an estimated budget using numbers with up to two decimal places.';
}

$preferredStartDate = null;
if ($values['preferred_start_date'] !== '') {
    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $values['preferred_start_date']);
    $today = new DateTimeImmutable('today');
    if (
        $parsedDate === false
        || $parsedDate->format('Y-m-d') !== $values['preferred_start_date']
        || $parsedDate < $today
    ) {
        $errors[] = 'Choose a valid preferred start date that is not in the past.';
    } else {
        $preferredStartDate = $parsedDate->format('Y-m-d');
    }
}

$additionalRequirements = $values['additional_requirements'];
$additionalLength = form_text_length($additionalRequirements);
if ($additionalLength === null || $additionalLength > 3000) {
    $errors[] = 'Additional requirements are too long or contain invalid text.';
}

$successRateLimited = true;
try {
    $successRateLimited = form_submission_is_rate_limited(
        $connection,
        'quote',
        '_last_quote_submission',
        30
    );
} catch (RuntimeException $exception) {
    error_log('Quote form cooldown could not be checked: ' . $exception->getMessage());
    form_preserve_values($oldValuesKey, $values);
    set_flash_message('error', 'We could not process your request right now. Please try again later.');
    form_redirect($quotePage);
}

if ($successRateLimited) {
    form_preserve_values($oldValuesKey, $values);
    set_flash_message('error', 'Please wait a short time before sending another quote request.');
    form_redirect($quotePage);
}

$activeService = null;
if ($serviceId !== false && $serviceId > 0) {
    try {
        $activeService = Service::getPublishedById($connection, $serviceId);
        if ($activeService === null) {
            $errors[] = 'Choose a service that is currently available.';
        }
    } catch (RuntimeException $exception) {
        error_log('Quote request could not verify the selected service: ' . $exception->getMessage());
        form_preserve_values($oldValuesKey, $values);
        set_flash_message('error', 'We could not submit your request right now. Please try again later.');
        form_redirect($quotePage);
    }
}

if ($errors !== []) {
    form_preserve_values($oldValuesKey, $values);
    set_flash_message('error', 'Please review your quote request: ' . implode(' ', $errors));
    form_redirect($quotePage);
}

$details = 'Project description:' . "\n" . $values['project_description'];
if ($additionalRequirements !== '') {
    $details .= "\n\nAdditional requirements:" . "\n" . $additionalRequirements;
}

try {
    $connection->beginTransaction();
    QuoteRequest::create($connection, [
        'service_id' => (int) $activeService['id'],
        'name' => $values['name'],
        'email' => $values['email'],
        'phone' => $values['phone'],
        'project_location' => $values['project_location'],
        'project_type' => $values['project_type'],
        'budget' => $values['budget'] !== '' ? $values['budget'] : null,
        'preferred_start_date' => $preferredStartDate,
        'details' => $details,
    ]);
    form_record_submission($connection, 'quote', '_last_quote_submission');
    $connection->commit();
} catch (RuntimeException $exception) {
    if ($connection->inTransaction()) {
        $connection->rollBack();
    }

    error_log('Quote request could not be saved: ' . $exception->getMessage());
    form_preserve_values($oldValuesKey, $values);
    set_flash_message('error', 'We could not submit your request right now. Please try again later or contact ZBS directly.');
    form_redirect($quotePage);
}

unset($_SESSION[$oldValuesKey]);
set_flash_message('success', 'Thank you. Your quote request has been received.');
form_redirect($quotePage);