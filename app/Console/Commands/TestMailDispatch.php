<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Throwable;

class TestMailDispatch extends Command
{
    protected $signature = 'mail:test-dispatch {email : Recipient for the test message} {--probe-only : Verify TCP and TLS without sending an email}';

    protected $description = 'Verify the configured SMTP connection and optionally send a test message.';

    public function handle(): int
    {
        $recipient = (string) $this->argument('email');
        if (! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            $this->error('Provide a valid recipient email address.');

            return self::INVALID;
        }

        if (config('mail.default') !== 'smtp') {
            $this->error('The configured default mailer is not SMTP. Set MAIL_MAILER=smtp before running this diagnostic.');

            return self::FAILURE;
        }

        $mailer = config('mail.mailers.smtp');
        $host = (string) ($mailer['host'] ?? '');
        $port = (int) ($mailer['port'] ?? 0);
        $scheme = strtolower((string) ($mailer['scheme'] ?? 'smtp'));

        $this->info("Connecting to SMTP host {$host}:{$port}.");

        try {
            $this->probeSmtp($host, $port, $scheme, (int) ($mailer['timeout'] ?? 15));
            $this->info('TCP and TLS SMTP handshake completed successfully.');
        } catch (Throwable $exception) {
            $this->error('SMTP handshake failed: '.$exception->getMessage());
            $this->line($exception->getTraceAsString());

            return self::FAILURE;
        }

        if ($this->option('probe-only')) {
            $this->info('Probe-only mode: no email was sent.');

            return self::SUCCESS;
        }

        try {
            Mail::mailer('smtp')->raw(
                'This is a test message from the ERP mail dispatch diagnostic.',
                function ($message) use ($recipient): void {
                    $message->to($recipient)->subject('ERP mail dispatch test');
                }
            );
            $this->info("Test email sent to {$recipient}.");

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error('SMTP email delivery failed: '.$exception->getMessage());
            $this->line($exception->getTraceAsString());

            return self::FAILURE;
        }
    }

    private function probeSmtp(string $host, int $port, string $scheme, int $timeout): void
    {
        if ($host === '' || $port < 1 || $port > 65535) {
            throw new RuntimeException('SMTP host or port is not configured correctly.');
        }

        $sslOptions = config('mail.mailers.smtp.stream.ssl', []);
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => $sslOptions['verify_peer'] ?? true,
                'verify_peer_name' => $sslOptions['verify_peer_name'] ?? true,
                'allow_self_signed' => $sslOptions['allow_self_signed'] ?? false,
                'peer_name' => $sslOptions['peer_name'] ?? $host,
            ],
        ]);
        $implicitTls = $scheme === 'smtps' || $port === 465;
        $target = ($implicitTls ? 'ssl://' : 'tcp://').$host.':'.$port;
        $socket = @stream_socket_client(
            $target,
            $errorCode,
            $errorMessage,
            max(1, $timeout),
            STREAM_CLIENT_CONNECT,
            $context
        );

        if ($socket === false) {
            throw new RuntimeException("Could not connect to {$host}:{$port} ({$errorCode}: {$errorMessage}).");
        }

        try {
            stream_set_timeout($socket, max(1, $timeout));
            $this->expectResponse($socket, [220], 'SMTP greeting');
            $this->writeCommand($socket, 'EHLO erp-system.local');
            $this->expectResponse($socket, [250], 'EHLO');

            if (! $implicitTls) {
                $this->writeCommand($socket, 'STARTTLS');
                $this->expectResponse($socket, [220], 'STARTTLS');

                if (stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT) !== true) {
                    throw new RuntimeException('The SMTP server did not establish a verified TLS connection.');
                }

                $this->writeCommand($socket, 'EHLO erp-system.local');
                $this->expectResponse($socket, [250], 'EHLO after STARTTLS');
            }

            $this->writeCommand($socket, 'QUIT');
            $this->expectResponse($socket, [221], 'QUIT');
        } finally {
            fclose($socket);
        }
    }

    private function writeCommand($socket, string $command): void
    {
        if (fwrite($socket, $command."\r\n") === false) {
            throw new RuntimeException("Could not write SMTP command: {$command}.");
        }
    }

    private function expectResponse($socket, array $expectedCodes, string $phase): void
    {
        $response = '';
        $responseCode = null;

        do {
            $line = fgets($socket, 515);
            if ($line === false) {
                $meta = stream_get_meta_data($socket);
                throw new RuntimeException($meta['timed_out'] ? "Timed out waiting for {$phase}." : "SMTP connection closed during {$phase}.");
            }

            $response .= trim($line).' ';
            if (preg_match('/^(\d{3})([ -])/', $line, $matches)) {
                $responseCode = (int) $matches[1];
                $continue = $matches[2] === '-';
            } else {
                $continue = true;
            }
        } while ($continue);

        $this->line(trim($response));

        if (! in_array($responseCode, $expectedCodes, true)) {
            throw new RuntimeException("Unexpected response during {$phase}: ".trim($response));
        }
    }
}
