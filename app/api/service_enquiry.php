<?php
/**
 * Short enquiry form on the service pages (app/views/enquiry-block.php).
 *
 * Saves the enquiry into lead_form_submissions, so it shows up in
 * Admin → Lead Form Submissions with the page it came from in the message, and
 * sends it to the CRM unless the budget is ₹50,000 or the business is still
 * planning to launch (same rule as leadform.php).
 */
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../utilities/CrmWebhook.php';
$options = require __DIR__ . '/../utilities/EnquiryOptions.php';

function se_fail($code, $message) {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message]);
    exit;
}

// Trim, collapse whitespace and cap the length of a one-line value.
function se_text($value, $max) {
    $value = is_scalar($value) ? preg_replace('/\s+/u', ' ', trim((string) $value)) : '';
    return mb_substr((string) $value, 0, $max);
}

$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) {
    se_fail(400, 'Invalid request.');
}

// Honeypot: a field real visitors never see. Bots that fill it get a fake success.
if (!empty($data['company_url'])) {
    echo json_encode(['success' => true]);
    exit;
}

// Light throttle: at most 5 enquiries per browser session every 10 minutes.
session_start();
$now = time();
$recent = array_filter($_SESSION['se_lead_times'] ?? [], function ($t) use ($now) { return $t > $now - 600; });
if (count($recent) >= 5) {
    se_fail(429, 'Too many attempts. Please try again in a few minutes.');
}

$fullName = se_text($data['full_name'] ?? '', 128);
$email    = se_text($data['email'] ?? '', 255);
$phone    = se_text($data['phone'] ?? '', 32);
$website  = se_text($data['website'] ?? '', 255);
$note     = se_text($data['message'] ?? '', 1000);
$businessType = se_text($data['business_type'] ?? '', 32);
$budget       = se_text($data['budget'] ?? '', 32);

if ($fullName === '') {
    se_fail(400, 'Please enter your name.');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    se_fail(400, 'Please enter a valid email address.');
}
$phoneDigits = preg_replace('/\D/', '', $phone);
if (strlen($phoneDigits) < 10 || strlen($phoneDigits) > 15) {
    se_fail(400, 'Please enter a valid phone number.');
}
if (!isset($options['business_types'][$businessType])) {
    se_fail(400, 'Please choose what describes your business.');
}
if (!isset($options['budgets'][$budget])) {
    se_fail(400, 'Please choose a monthly marketing budget.');
}

// Where the enquiry came from, so leads can be traced to a page and a source.
$page     = se_text($data['page'] ?? '', 160);
$page     = preg_match('#^/[A-Za-z0-9_\-/]*$#', $page) ? $page : '(unknown)';
$cameFrom = se_text($data['came_from'] ?? '', 200);
$campaign = se_text($data['campaign'] ?? '', 200);

$lines = [
    'Service page enquiry',
    'Page: ' . $page,
    'Came from: ' . ($cameFrom !== '' ? $cameFrom : 'direct or not known'),
];
if ($campaign !== '') {
    $lines[] = 'Campaign: ' . $campaign;
}
if ($note !== '') {
    $lines[] = '';
    $lines[] = $note;
}
$message = implode("\n", $lines);

$crmSkipped = $budget === '50000' || $businessType === 'planning_to_launch';
$ipAddress  = $_SERVER['REMOTE_ADDR'] ?? null;
$userAgent  = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);

try {
    $pdo = Database::getInstance();
    $stmt = $pdo->prepare(
        "INSERT INTO lead_form_submissions (full_name, email, phone, business_type, budget, crm_skipped, website, message, ip_address, user_agent)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([$fullName, $email, $phone, $businessType, $budget, $crmSkipped ? 1 : 0, $website !== '' ? $website : null, $message, $ipAddress, $userAgent]);
    $leadId = (int) $pdo->lastInsertId();
} catch (Exception $e) {
    error_log('service_enquiry.php: ' . $e->getMessage());
    se_fail(500, 'Something went wrong. Please call or WhatsApp us instead.');
}

$recent[] = $now;
$_SESSION['se_lead_times'] = array_values($recent);
session_write_close(); // don't hold the session lock while waiting on the CRM

// The lead is already saved, so a CRM failure is only logged.
if ($crmSkipped) {
    error_log("service_enquiry.php: lead $leadId saved but not sent to CRM (budget=$budget, business_type=$businessType)");
} else {
    CrmWebhook::send([
        'id'            => $leadId,
        'source'        => 'Service page: ' . $page,
        'full_name'     => $fullName,
        'email'         => $email,
        'phone'         => $phone,
        'business_type' => $options['business_types'][$businessType],
        'budget'        => $options['budgets'][$budget],
        'website'       => $website,
        'message'       => $message,
        'submitted_at'  => date('Y-m-d H:i:s'),
    ], 'service_enquiry.php');
}

echo json_encode(['success' => true, 'lead_type' => $crmSkipped ? 'not_qualified' : 'qualified']);
