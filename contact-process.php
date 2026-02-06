<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

error_reporting(E_ALL);
ini_set('display_errors', '0'); // set '1' only while testing

require __DIR__ . '/phpmailer/Exception.php';
require __DIR__ . '/phpmailer/PHPMailer.php';
require __DIR__ . '/phpmailer/SMTP.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  exit('Method Not Allowed');
}

function postv(string $key, int $maxLen = 6000): string {
  $val = $_POST[$key] ?? '';
  if (!is_string($val)) return '';
  $val = trim($val);
  if (strlen($val) > $maxLen) $val = substr($val, 0, $maxLen);
  return $val;
}

$name     = postv('name', 120);
$email    = postv('email', 180);
$whatsapp = postv('whatsapp', 60);
$service  = postv('service', 120);
$deadline = postv('deadline', 120);
$budget   = postv('budget', 120);
$message  = postv('message', 6000);

if ($name === '' || $email === '' || $service === '' || $message === '') {
  http_response_code(400);
  exit('ERROR: Please fill in Name, Email, Service, and Project Details.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
  http_response_code(400);
  exit('ERROR: Invalid email address.');
}

if (preg_match("/[\r\n]/", $email) || preg_match("/[\r\n]/", $name)) {
  http_response_code(400);
  exit('ERROR: Invalid input.');
}

// Safe HTML
$safeName     = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');
$safeEmail    = htmlspecialchars($email, ENT_QUOTES, 'UTF-8');
$safeWhatsapp = htmlspecialchars($whatsapp, ENT_QUOTES, 'UTF-8');
$safeService  = htmlspecialchars($service, ENT_QUOTES, 'UTF-8');
$safeDeadline = htmlspecialchars($deadline, ENT_QUOTES, 'UTF-8');
$safeBudget   = htmlspecialchars($budget, ENT_QUOTES, 'UTF-8');
$safeMessage  = nl2br(htmlspecialchars($message, ENT_QUOTES, 'UTF-8'));

/*
  cPanel settings from your screenshot:
  Outgoing server: mail.nasdigital.uk
  SMTP Port: 465
  Security: SSL/TLS
*/
$SMTP_HOST = 'mail.nasdigital.uk';
$SMTP_USER = 'info@nasdigital.uk';
$SMTP_PASS = 'info%nas%digital'; // change this in cPanel because it was exposed
$TO_EMAIL  = 'info@nasdigital.uk';

$mail = new PHPMailer(true);

try {
  $mail->CharSet  = 'UTF-8';
  $mail->Encoding = 'base64';

  $mail->isSMTP();
  $mail->Host       = $SMTP_HOST;
  $mail->SMTPAuth   = true;
  $mail->Username   = $SMTP_USER;
  $mail->Password   = $SMTP_PASS;

  // IMPORTANT: Use SMTPS for port 465
  $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
  $mail->Port       = 465;

  // Helpful if server has strict auth handling
  $mail->AuthType   = 'LOGIN';

  // Debug only while testing:
  // $mail->SMTPDebug = 2;
  // $mail->Debugoutput = 'error_log';

  $mail->setFrom($SMTP_USER, 'Nas Digital Website');
  $mail->addAddress($TO_EMAIL);
  $mail->addReplyTo($email, $name);

  $mail->isHTML(true);
  $mail->Subject = 'New Contact Form Message';

  $mail->Body = "
    <div style='font-family:Arial,sans-serif;line-height:1.6'>
      <h2 style='margin:0 0 12px'>New Message From Website</h2>

      <table cellpadding='0' cellspacing='0' style='width:100%;max-width:720px'>
        <tr><td style='padding:6px 0'><strong>Name:</strong> {$safeName}</td></tr>
        <tr><td style='padding:6px 0'><strong>Email:</strong> {$safeEmail}</td></tr>
        <tr><td style='padding:6px 0'><strong>WhatsApp:</strong> {$safeWhatsapp}</td></tr>
        <tr><td style='padding:6px 0'><strong>Service:</strong> {$safeService}</td></tr>
        <tr><td style='padding:6px 0'><strong>Deadline:</strong> {$safeDeadline}</td></tr>
        <tr><td style='padding:6px 0'><strong>Budget:</strong> {$safeBudget}</td></tr>
      </table>

      <hr style='border:none;border-top:1px solid #e5e7eb;margin:16px 0' />

      <p style='margin:0 0 8px'><strong>Message:</strong></p>
      <div style='padding:12px;border:1px solid #e5e7eb;border-radius:10px;background:#fafafa'>
        {$safeMessage}
      </div>
    </div>
  ";

  $mail->AltBody =
"New Message From Website

Name: {$name}
Email: {$email}
WhatsApp: {$whatsapp}
Service: {$service}
Deadline: {$deadline}
Budget: {$budget}

Message:
{$message}
";

  $mail->send();
  header('Location: thanks.html', true, 302);
  exit;

} catch (Exception $e) {
  http_response_code(500);
  exit('ERROR: Mail could not be sent. ' . $mail->ErrorInfo);
}
