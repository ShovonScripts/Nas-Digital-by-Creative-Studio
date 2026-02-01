<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Live server এ error display বন্ধ রাখবেন
error_reporting(E_ALL);
ini_set('display_errors', 1);

require __DIR__ . '/phpmailer/Exception.php';
require __DIR__ . '/phpmailer/PHPMailer.php';
require __DIR__ . '/phpmailer/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo "Invalid request.";
    exit;
}

function postv($key) {
    return isset($_POST[$key]) ? trim($_POST[$key]) : '';
}

$name     = postv('name');
$email    = postv('email');
$whatsapp = postv('whatsapp');
$service  = postv('service');
$deadline = postv('deadline');
$budget   = postv('budget');
$message  = postv('message');

if ($name === '' || $email === '' || $service === '' || $message === '') {
    echo "Please fill: Name, Email, Service, Message.";
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo "Invalid Email";
    exit;
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = 'mail.nasdigital.uk';   // CORRECT HOST
    $mail->SMTPAuth   = true;
    $mail->Username   = 'info@nasdigital.uk';   // CORRECT EMAIL
    $mail->Password   = '';      // CORRECT PASSWORD
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
    $mail->Port       = 465;

    $mail->setFrom('info@nasdigital.uk', 'Nas Digital Website');
    $mail->addAddress('info@nasdigital.uk');
    $mail->addReplyTo($email, $name);

    $mail->isHTML(true);
    $mail->Subject = 'New Contact Form Message';

    $mail->Body = "
        <h3>New Message From Website</h3>
        <p><strong>Name:</strong> {$name}</p>
        <p><strong>Email:</strong> {$email}</p>
        <p><strong>WhatsApp:</strong> {$whatsapp}</p>
        <p><strong>Service:</strong> {$service}</p>
        <p><strong>Deadline:</strong> {$deadline}</p>
        <p><strong>Budget:</strong> {$budget}</p>
        <p><strong>Message:</strong><br>" . nl2br(htmlspecialchars($message)) . "</p>
    ";

    $mail->AltBody = 
"New Message:
Name: $name
Email: $email
WhatsApp: $whatsapp
Service: $service
Deadline: $deadline
Budget: $budget

Message:
$message";

    $mail->send();

    header("Location: thanks.html");
    exit;

} catch (Exception $e) {
    echo "Mail failed: " . $mail->ErrorInfo;
}
