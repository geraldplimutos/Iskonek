<?php

define('SMTP_EMAIL', 'limutosgerald@gmail.com');
define('SMTP_APP_PASSWORD', 'zsce wtul frqr gini');

function send_otp_email(string $to, int $otp): bool
{
    $smtp = @fsockopen('ssl://smtp.gmail.com', 465, $errno, $errstr, 15);
    if (!$smtp) {
        return false;
    }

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

    $read();
    fwrite($smtp, "EHLO localhost\r\n");
    $read();
    fwrite($smtp, "AUTH LOGIN\r\n");
    $read();
    fwrite($smtp, base64_encode(SMTP_EMAIL) . "\r\n");
    $read();
    fwrite($smtp, base64_encode(SMTP_APP_PASSWORD) . "\r\n");

    if (strpos($read(), '235') === false) {
        fclose($smtp);
        return false;
    }

    fwrite($smtp, 'MAIL FROM:<' . SMTP_EMAIL . ">\r\n");
    $read();
    fwrite($smtp, 'RCPT TO:<' . $to . ">\r\n");
    $read();
    fwrite($smtp, "DATA\r\n");
    $read();

    $message = 'From: ISKONEK <' . SMTP_EMAIL . ">\r\n"
        . "To: <$to>\r\n"
        . "Subject: ISKONEK Verification Code\r\n"
        . "Content-Type: text/plain; charset=UTF-8\r\n\r\n"
        . "Your ISKONEK verification code is: $otp\r\n.\r\n";
    fwrite($smtp, $message);
    $read();

    fwrite($smtp, "QUIT\r\n");
    fclose($smtp);

    return true;
}
