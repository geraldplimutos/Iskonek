<?php

declare(strict_types=1);

// Replace these placeholders with your Gmail address and a NEW Gmail App Password.
// Do not use the App Password that was previously pasted into the chat; revoke it first.
define('SMTP_EMAIL', 'limutosgerald@gmail.com');
define('SMTP_APP_PASSWORD', 'zsce wtul frqr gini');

function send_otp_email(string $to, int $otp): bool
{
    if (!filter_var(SMTP_EMAIL, FILTER_VALIDATE_EMAIL)
        || !filter_var($to, FILTER_VALIDATE_EMAIL)
        || SMTP_APP_PASSWORD === 'YOUR_NEW_GMAIL_APP_PASSWORD') {
        error_log('ISKONEK mail: Configure a valid sender email and Gmail App Password in config/mail.php.');
        return false;
    }

    $smtp = @fsockopen('ssl://smtp.gmail.com', 465, $errno, $errstr, 15);
    if (!$smtp) {
        error_log("ISKONEK mail: SMTP connection failed ($errno): $errstr");
        return false;
    }

    stream_set_timeout($smtp, 15);

    $read = function () use ($smtp): string {
        $response = '';
        while (($line = fgets($smtp, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    };

    $command = function (string $command) use ($smtp, $read): string {
        fwrite($smtp, $command . "\r\n");
        return $read();
    };

    try {
        if (strpos($read(), '220') !== 0) throw new RuntimeException('SMTP greeting failed.');
        if (strpos($command('EHLO localhost'), '250') !== 0) throw new RuntimeException('SMTP EHLO failed.');
        if (strpos($command('AUTH LOGIN'), '334') !== 0) throw new RuntimeException('SMTP AUTH LOGIN failed.');
        if (strpos($command(base64_encode(SMTP_EMAIL)), '334') !== 0) throw new RuntimeException('SMTP username rejected.');
        if (strpos($command(base64_encode(preg_replace('/\\s+/', '', SMTP_APP_PASSWORD))), '235') !== 0) {
            throw new RuntimeException('SMTP authentication failed.');
        }

        if (strpos($command('MAIL FROM:<' . SMTP_EMAIL . '>'), '250') !== 0) throw new RuntimeException('SMTP sender rejected.');
        $recipientResponse = $command('RCPT TO:<' . $to . '>');
        if (strpos($recipientResponse, '250') !== 0 && strpos($recipientResponse, '251') !== 0) {
            throw new RuntimeException('SMTP recipient rejected.');
        }
        if (strpos($command('DATA'), '354') !== 0) throw new RuntimeException('SMTP DATA command failed.');

        $message = 'From: ISKONEK <' . SMTP_EMAIL . ">\r\n"
            . "To: <$to>\r\n"
            . "Subject: ISKONEK Verification Code\r\n"
            . "MIME-Version: 1.0\r\n"
            . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
            . "Your ISKONEK verification code is: $otp\r\n"
            . "This code expires in 10 minutes. If you did not request this, ignore this email.\r\n";

        // SMTP requires a leading dot in message lines to be doubled.
        $message = preg_replace('/(?m)^\\./', '..', $message);
        fwrite($smtp, $message . "\r\n.\r\n");
        $accepted = $read();
        $command('QUIT');
        fclose($smtp);
        return strpos($accepted, '250') === 0;
    } catch (Throwable $e) {
        error_log('ISKONEK mail error: ' . $e->getMessage());
        @fwrite($smtp, "QUIT\r\n");
        fclose($smtp);
        return false;
    }
}
