<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/vendor/autoload.php';

function generateVerificationCode(): string {
    return str_pad(strval(random_int(0, 999999)), 6, '0', STR_PAD_LEFT);
}

function sendVerificationEmail(string $email, string $code, string $type = 'subscribe'): bool {
    $safeFilename = urlencode($email) . "_{$type}.txt";
    $path = __DIR__ . "/pending_verifications/{$safeFilename}";

    if (!file_put_contents($path, $code)) {
        error_log("❌ Failed to write verification code to $path");
        return false;
    } else {
        error_log("✅ Code written to $path");
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'localhost';
        $mail->Port = 1025;
        $mail->SMTPAuth = false;

        $mail->setFrom('no-reply@example.com', 'XKCD Comic Bot');
        $mail->addAddress($email);
        $mail->Subject = 'Your Verification Code';
        $mail->isHTML(true);

        // Match exact format based on type
        if ($type === 'unsubscribe') {
            $mail->Body = "<p>To confirm un-subscription, use this code: <strong>$code</strong></p>";
        } else {
            $mail->Body = "<p>Your verification code is: <strong>$code</strong></p>";
        }

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("❌ Email send failed: {$mail->ErrorInfo}");
        return false;
    }
}

function registerEmail(string $email): bool {
    $file = __DIR__ . '/registered_emails.txt';
    $emails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    if (!in_array($email, $emails)) {
        file_put_contents($file, $email . PHP_EOL, FILE_APPEND);
    }
    return true;
}

function unsubscribeEmail(string $email): bool {
    $file = __DIR__ . '/registered_emails.txt';
    $emails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $emails = array_filter($emails, fn($e) => trim($e) !== trim($email));
    file_put_contents($file, implode(PHP_EOL, $emails) . PHP_EOL);
    return true;
}
function verifyCode(string $email, string $code, string $type = 'subscribe'): bool {
  $path = __DIR__ . "/pending_verifications/" . urlencode($email) . "_{$type}.txt";

  if (!file_exists($path)) {
      return false;
  }

  $savedCode = trim(file_get_contents($path));
  return $savedCode === $code;
}
function fetchAndFormatXKCDData(): string {
    $randomId = random_int(1, 2800);
    $url = "https://xkcd.com/{$randomId}/info.0.json";
    $json = file_get_contents($url);
    if (!$json) return '';

    $comic = json_decode($json, true);
    $img = htmlspecialchars($comic['img']);

    return "
    <h2>XKCD Comic</h2>
    <img src=\"$img\" alt=\"XKCD Comic\">
    <p><a href=\"#\" id=\"unsubscribe-button\">Unsubscribe</a></p>
    ";
}

function sendXKCDUpdatesToSingleUser(string $email): void {
    $comicHtml = fetchAndFormatXKCDData();
    $unsubscribeUrl = "http://localhost:8000/unsubscribe.php?email=" . urlencode($email);
    $finalHtml = str_replace('#', $unsubscribeUrl, $comicHtml);

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'localhost';
        $mail->Port = 1025;
        $mail->SMTPAuth = false;

        $mail->setFrom('no-reply@example.com', 'XKCD Comic Bot');
        $mail->addAddress($email);
        $mail->Subject = 'Welcome! Here’s your first XKCD Comic';
        $mail->isHTML(true);
        $mail->Body = $finalHtml;

        $mail->send();
    } catch (Exception $e) {
        error_log("Welcome comic email to $email failed: {$mail->ErrorInfo}");
    }
}

function sendXKCDUpdatesToSubscribers(): void {
    $file = __DIR__ . '/registered_emails.txt';
    if (!file_exists($file)) return;

    $emails = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $comicHtml = fetchAndFormatXKCDData();

    foreach ($emails as $email) {
        $unsubscribeUrl = "http://localhost:8000/unsubscribe.php?email=" . urlencode($email);
        $finalHtml = str_replace('#', $unsubscribeUrl, $comicHtml);

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'localhost';
            $mail->Port = 1025;
            $mail->SMTPAuth = false;

            $mail->setFrom('no-reply@example.com', 'XKCD Comic Bot');
            $mail->addAddress($email);
            $mail->Subject = 'Your XKCD Comic';
            $mail->isHTML(true);
            $mail->Body = $finalHtml;

            $mail->send();

            // ✅ Log successful send
            error_log("✅ Email sent to $email\n", 3, "/tmp/xkcd_cron.log");

        } catch (Exception $e) {
            // ❌ Log failure
            error_log("❌ Failed to send to $email: {$mail->ErrorInfo}\n", 3, "/tmp/xkcd_cron.log");
        }
    }
}