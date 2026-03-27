<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

$autoloadCandidates = [
    __DIR__ . '/../vendor/autoload.php',
    __DIR__ . '/../PHPMailer/src/PHPMailer.php',
];

if (file_exists($autoloadCandidates[0])) {
    require_once $autoloadCandidates[0];
} elseif (file_exists($autoloadCandidates[1])) {
    require_once __DIR__ . '/../PHPMailer/src/Exception.php';
    require_once __DIR__ . '/../PHPMailer/src/PHPMailer.php';
    require_once __DIR__ . '/../PHPMailer/src/SMTP.php';
}

function sendPlainTextEmail(string $toEmail, string $toName, string $subject, string $body): array
{
    if (!class_exists(PHPMailer::class)) {
        return ['success' => false, 'error' => 'PHPMailer is not installed. Run composer install.'];
    }

    $smtp = config()['smtp'];
    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host = $smtp['host'];
        $mail->Port = (int) $smtp['port'];
        $mail->SMTPAuth = true;
        $mail->Username = $smtp['username'];
        $mail->Password = $smtp['password'];

        if (!empty($smtp['encryption'])) {
            $mail->SMTPSecure = $smtp['encryption'];
        }

        $mail->setFrom($smtp['from_email'], $smtp['from_name']);
        $mail->addAddress($toEmail, $toName);
        $mail->Subject = $subject;
        $mail->Body = $body;
        $mail->isHTML(false);

        $mail->send();
        return ['success' => true, 'error' => null];
    } catch (Exception $e) {
        return ['success' => false, 'error' => $mail->ErrorInfo ?: $e->getMessage()];
    }
}
