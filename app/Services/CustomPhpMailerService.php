<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use PHPMailer\PHPMailer\Exception as PHPMailerException;
use PHPMailer\PHPMailer\PHPMailer;
use Throwable;

class CustomPhpMailerService
{
    /**
     * @return array{success: bool, error: string|null}
     */
    public function send(string $toEmail, string $toName, string $subject, string $htmlBody): array
    {
        try {


            $host = (string) config('mail.mailers.smtp.host');
            $username = (string) config('mail.mailers.smtp.username');
            $password = (string) config('mail.mailers.smtp.password');
            $port = (int) config('mail.mailers.smtp.port');
            $fromAddress = (string) config('mail.from.address');
            $fromName = (string) config('mail.from.name');

            if ($host === '' || $username === '' || $password === '' || $fromAddress === '') {
                throw new \RuntimeException('SMTP host, username, password, and sender address must be configured.');
            }

            $mail = new PHPMailer(true);
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->SMTPAuth = true;
            $mail->Username = $username;
            $mail->Password = $password;
            $mail->Port = $port;
            $mail->Timeout = (int) config('mail.mailers.smtp.timeout', 15);
            $mail->SMTPDebug = PHPMailer::DEBUG_OFF;
            $mail->CharSet = PHPMailer::CHARSET_UTF8;
            $mail->SMTPSecure = $port === 465
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;

            $mail->SMTPOptions = [
                'ssl' => [
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                    'allow_self_signed' => false,
                    'peer_name' => $host,
                ],
            ];

            $mail->setFrom($fromAddress, $fromName);
            $mail->addAddress($toEmail, $toName);
            $mail->addReplyTo($fromAddress, $fromName);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;
            $mail->AltBody = strip_tags(str_replace(
                ['<br>', '<br/>', '<br />', '</p>'],
                ["\n", "\n", "\n", "\n\n"],
                $htmlBody
            ));

            $mail->send();

            return ['success' => true, 'error' => null];
        } catch (Throwable $exception) {
            $error = $exception instanceof PHPMailerException && isset($mail) && $mail->ErrorInfo !== ''
                ? $mail->ErrorInfo
                : $exception->getMessage();

            Log::error('Direct PHPMailer delivery failed.', [
                'recipient' => $toEmail,
                'host' => config('mail.mailers.smtp.host'),
                'port' => config('mail.mailers.smtp.port'),
                'error' => $error,
                'exception' => $exception,
            ]);

            return ['success' => false, 'error' => $error];
        }
    }
}
