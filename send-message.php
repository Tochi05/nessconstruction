<?php
header('Content-Type: application/json');

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/config.php';
require __DIR__ . '/vendor/autoload.php';

function respond($success, $message, $code = 200)
{
    http_response_code($code);
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(false, 'Invalid request.', 405);
}

// Honeypot: real visitors never see this field, bots fill it in
if (!empty($_POST['website'])) {
    respond(true, 'Thank you! Your message has been sent.');
}

$name    = trim($_POST['name'] ?? '');
$email   = trim($_POST['email'] ?? '');
$phone   = trim($_POST['phone'] ?? '');
$service = trim($_POST['service'] ?? '');
$message = trim($_POST['message'] ?? '');

if ($name === '' || $message === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    respond(false, 'Please enter your name, a valid email address and your message.', 422);
}

if (strlen($name) > 100 || strlen($email) > 150 || strlen($phone) > 30 || strlen($message) > 5000) {
    respond(false, 'One of the fields is too long.', 422);
}

$allowedServices = ['Mining Engineering', 'Crane Services', 'Consultancy', 'Architecture', 'Other'];
if (!in_array($service, $allowedServices, true)) {
    $service = 'Not specified';
}
if ($phone === '') {
    $phone = 'Not provided';
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = MAIL_HOST;
    $mail->SMTPAuth   = true;
    $mail->Username   = MAIL_USERNAME;
    $mail->Password   = MAIL_PASSWORD;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = MAIL_PORT;
    $mail->CharSet    = 'UTF-8';

    // Sent from your own mailbox; replying goes straight to the visitor
    $mail->setFrom(MAIL_FROM, MAIL_NAME);
    $mail->addAddress(MAIL_TO);
    $mail->addReplyTo($email, $name);

    $safeName    = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
    $safeEmail   = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
    $safePhone   = htmlspecialchars($phone, ENT_QUOTES, 'UTF-8');
    $safeService = htmlspecialchars($service, ENT_QUOTES, 'UTF-8');
    $safeMessage = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

    $mail->isHTML(true);
    $mail->Subject = 'New website enquiry: ' . $service;
    $mail->Body    = "
        <h2>New enquiry from the website</h2>
        <p><strong>Name:</strong> {$safeName}</p>
        <p><strong>Email:</strong> {$safeEmail}</p>
        <p><strong>Phone:</strong> {$safePhone}</p>
        <p><strong>Service:</strong> {$safeService}</p>
        <p><strong>Project details:</strong><br>{$safeMessage}</p>
    ";
    $mail->AltBody = "New enquiry from the website\n\n"
        . "Name: {$name}\nEmail: {$email}\nPhone: {$phone}\nService: {$service}\n\n"
        . "Project details:\n{$message}";

            $mail->send();
    respond(true, 'Thank you! Your message has been sent. We will be in touch soon.');
} catch (Exception $e) {
    error_log('Contact form mail error: ' . $mail->ErrorInfo);
    respond(false, 'Sorry, your message could not be sent right now. Please try again or email us directly.', 500);
}