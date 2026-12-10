<?php

declare(strict_types=1);

namespace App\Services;

use PHPMailer\PHPMailer\Exception as MailException;
use PHPMailer\PHPMailer\PHPMailer;
use RuntimeException;

/**
 * Sends e-mail through PHP mail() or SMTP (PHPMailer), per the "mail" config block.
 */
final class Mailer
{
    /** @param array<string, mixed> $config the "mail" config block */
    public function __construct(private array $config)
    {
    }

    /**
     * @param array<string, string> $attachments file name => absolute path
     */
    public function sendText(string $to, string $subject, string $body, array $attachments = []): void
    {
        $mail = new PHPMailer(true);
        try {
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->Encoding = PHPMailer::ENCODING_BASE64;
            if (($this->config['transport'] ?? 'mail') === 'smtp') {
                $smtp = is_array($this->config['smtp'] ?? null) ? $this->config['smtp'] : [];
                $mail->isSMTP();
                $mail->Host = (string) ($smtp['host'] ?? '');
                $mail->Port = (int) ($smtp['port'] ?? 587);
                $mail->Timeout = 15;
                $username = (string) ($smtp['username'] ?? '');
                if ($username !== '') {
                    $mail->SMTPAuth = true;
                    $mail->Username = $username;
                    $mail->Password = (string) ($smtp['password'] ?? '');
                }
                $encryption = (string) ($smtp['encryption'] ?? 'tls');
                if ($encryption === 'ssl') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
                } elseif ($encryption === 'tls') {
                    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                } else {
                    $mail->SMTPSecure = '';
                    $mail->SMTPAutoTLS = false;
                }
            } else {
                $mail->isMail();
            }
            $mail->setFrom((string) ($this->config['from_email'] ?? ''), (string) ($this->config['from_name'] ?? 'BKtiroid'));
            $mail->addAddress($to);
            $mail->Subject = $subject;
            $mail->Body = $body;
            $mail->isHTML(false);
            foreach ($attachments as $name => $path) {
                $mail->addAttachment($path, $name);
            }
            $mail->send();
        } catch (MailException $e) {
            throw new RuntimeException('Mail could not be sent: ' . $mail->ErrorInfo, 0, $e);
        }
    }
}
