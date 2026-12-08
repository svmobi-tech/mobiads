<?php
/**
 * Processes the site's "Send Message" contact form (id="contactForm") via AJAX.
 * Expects POST: name, email, msg_subject, phone_number, message.
 * Echoes the literal string "success" on success, or an error message otherwise —
 * this exact contract is what assets/js/contact-form-script.js (and the inline
 * equivalent in html/newdesign/contact.html) checks for.
 */

header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo 'Invalid request method.';
    exit;
}

function clean_field($value) {
    $value = isset($value) ? trim($value) : '';
    // Strip anything that could be used for header/CRLF injection in the mail headers or body.
    return str_replace(["\r", "\n"], ' ', strip_tags($value));
}

$name         = clean_field($_POST['name'] ?? '');
$email        = clean_field($_POST['email'] ?? '');
$msg_subject  = clean_field($_POST['msg_subject'] ?? '');
$phone_number = clean_field($_POST['phone_number'] ?? '');
$message      = trim(strip_tags($_POST['message'] ?? ''));

if ($name === '' || $email === '' || $msg_subject === '' || $message === '') {
    echo 'Please fill in all required fields.';
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo 'Please enter a valid email address.';
    exit;
}

$to      = 'support@mobiads.me';
$subject = 'Mobiads contact form: ' . $msg_subject;

$body  = "New message submitted through the Mobiads contact form.\n\n";
$body .= "Name: {$name}\n";
$body .= "Email: {$email}\n";
if ($phone_number !== '') {
    $body .= "Phone: {$phone_number}\n";
}
$body .= "Subject: {$msg_subject}\n\n";
$body .= "Message:\n{$message}\n";

$headers   = [];
$headers[] = 'From: Mobiads Website <no-reply@mobiads.me>';
$headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
$headers[] = 'X-Mailer: PHP/' . phpversion();

$sent = @mail($to, $subject, $body, implode("\r\n", $headers));

if ($sent) {
    echo 'success';
} else {
    echo 'Sorry, your message could not be sent right now. Please try again later or email support@mobiads.me directly.';
}
