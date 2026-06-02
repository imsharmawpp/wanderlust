<?php
require_once __DIR__ . '/config/db.php';

/* ── Handle both AJAX and normal form POST ── */
if (!isPost()) {
    /* Direct page visit → redirect to contact page */
    redirect('/contact.php');
}

$name        = sanitize($_POST['name']        ?? '');
$phone       = preg_replace('/\D/', '', $_POST['phone'] ?? '');
$email       = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL) ? sanitize($_POST['email']) : '';
$destination = sanitize($_POST['destination'] ?? '');
$message     = sanitize($_POST['message']     ?? '');
$source      = sanitize($_POST['source']      ?? 'website');

$errors = [];
if (strlen(trim($name)) < 2) $errors[] = 'Please enter your name.';
if (strlen($phone) < 10)     $errors[] = 'Please enter a valid 10-digit phone number.';

if (!empty($errors)) {
    if (isAjax()) {
        jsonResponse(['success' => false, 'errors' => $errors], 422);
    }
    redirect('/contact.php?error=' . urlencode(implode(', ', $errors)));
}

/* UTM tracking */
$utm_source   = sanitize($_POST['utm_source']   ?? ($_COOKIE['utm_source']   ?? ''));
$utm_medium   = sanitize($_POST['utm_medium']   ?? ($_COOKIE['utm_medium']   ?? ''));
$utm_campaign = sanitize($_POST['utm_campaign'] ?? ($_COOKIE['utm_campaign'] ?? ''));

/* Insert lead */
try {
    $stmt = db()->prepare("
        INSERT INTO enquiries
            (name, email, phone, destination, message, source, utm_source, utm_medium, utm_campaign)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$name, $email, $phone, $destination, $message, $source, $utm_source, $utm_medium, $utm_campaign]);
    $enquiry_id = db()->lastInsertId();
} catch (PDOException $e) {
    error_log('Enquiry error: ' . $e->getMessage());
    if (isAjax()) {
        jsonResponse(['success' => false, 'message' => 'Server error. Please try again.'], 500);
    }
    redirect('/contact.php?error=server');
}

/* Email notification (non-blocking) */
$ref = 'ENQ-' . str_pad($enquiry_id, 5, '0', STR_PAD_LEFT);
$admin_email = ENQUIRY_EMAIL;
$subject     = "New Enquiry $ref – $destination";
$body        = "New travel enquiry received:\n\nRef:         $ref\nName:        $name\nPhone:       $phone\nEmail:       $email\nDestination: $destination\nMessage:     $message\n\nView in admin:\n" . SITE_URL . "/admin/leads.php?id=$enquiry_id";
@mail($admin_email, $subject, $body, "From: " . SITE_NAME . " <noreply@wanderlust.in>\r\nReply-To: $email");

/* Auto-reply to customer */
if ($email) {
    $auto_subj = "We received your enquiry – " . SITE_NAME;
    $auto_body = "Dear $name,\n\nThank you for contacting " . SITE_NAME . ".\n\nYour enquiry reference: $ref\n\nOur travel expert will call you on $phone within 30 minutes.\n\nFor urgent queries, WhatsApp us: https://wa.me/" . ADMIN_EMAIL . "\n\nRegards,\n" . SITE_NAME . " Team";
    @mail($email, $auto_subj, $auto_body, "From: " . SITE_NAME . " <noreply@wanderlust.in>");
}

/* Respond */
if (isAjax()) {
    jsonResponse([
        'success' => true,
        'message' => 'Thank you! Our travel expert will call you within 30 minutes.',
        'ref'     => $ref,
    ]);
}

/* Normal form POST (non-AJAX) → redirect back with success */
redirect('/contact.php?success=1&ref=' . urlencode($ref));
