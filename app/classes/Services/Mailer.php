<?php

declare(strict_types=1);

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Сервис отправки электронных писем через SMTP с использованием PHPMailer.
 */
class Mailer
{
    /**
     * Отправляет текстовое письмо указанному получателю.
     *
     * @param string $to Email-адрес получателя.
     * @param string $subject Тема письма.
     * @param string $body Текст письма.
     * @return bool True при успешной отправке, false при ошибке.
     */
    public function send(string $to, string $subject, string $body): bool
    {
        // Защита от инъекции заголовков
        $to = str_replace(["\r", "\n"], '', $to);
        $subject = str_replace(["\r", "\n"], ' ', $subject);

        if (filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        if (!getenv('MAIL_HOST')) {
            return $this->sendNative($to, $subject, $body);
        }

        try {
            $this->sendSmtp($to, $subject, $body);

            return true;
        } catch (\Throwable $e) {
            error_log('Mailer error: ' . $e->getMessage());

            return false;
        }
    }

    private function sendNative(string $to, string $subject, string $body): bool
    {
        $headers = "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64";

        return @mail($to, $this->encodeHeader($subject), chunk_split(base64_encode($body)), $headers);
    }

    private function sendSmtp(string $to, string $subject, string $body): void
    {
        $host = (string) getenv('MAIL_HOST');
        $secure = strtolower((string) (getenv('MAIL_SECURE') ?: 'tls'));
        $port = (int) (getenv('MAIL_PORT') ?: ($secure === 'ssl' ? 465 : 587));
        $user = (string) getenv('MAIL_USER');
        $password = (string) getenv('MAIL_PASSWORD');
        $from = (string) (getenv('MAIL_FROM') ?: $user);
        $fromName = (string) (getenv('MAIL_FROM_NAME') ?: 'RPG Clicker');

        if (filter_var($from, FILTER_VALIDATE_EMAIL) === false) {
            throw new \RuntimeException('MAIL_FROM is not a valid email address');
        }

        $remote = ($secure === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $fp = @stream_socket_client($remote, $errno, $errstr, 15);

        if (!$fp) {
            throw new \RuntimeException("SMTP connection failed: $errstr ($errno)");
        }

        stream_set_timeout($fp, 15);

        try {
            $this->expect($fp, '220');
            $this->command($fp, 'EHLO localhost', '250');

            if ($secure === 'tls') {
                $this->command($fp, 'STARTTLS', '220');

                if (!stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new \RuntimeException('Unable to start TLS');
                }

                $this->command($fp, 'EHLO localhost', '250');
            }

            if ($user !== '') {
                $this->command($fp, 'AUTH LOGIN', '334');
                $this->command($fp, base64_encode($user), '334');
                $this->command($fp, base64_encode($password), '235');
            }

            $this->command($fp, "MAIL FROM:<$from>", '250');
            $this->command($fp, "RCPT TO:<$to>", '250,251');
            $this->command($fp, 'DATA', '354');

            $message = 'From: ' . $this->encodeHeader($fromName) . " <$from>\r\n"
                . "To: <$to>\r\n"
                . 'Subject: ' . $this->encodeHeader($subject) . "\r\n"
                . 'Date: ' . date('r') . "\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n"
                . "Content-Transfer-Encoding: base64\r\n\r\n"
                . chunk_split(base64_encode($body));

            // Тело в base64, поэтому строк, начинающихся с точки, не бывает
            $this->command($fp, $message . "\r\n.", '250');
            $this->command($fp, 'QUIT', '221');
        } finally {
            fclose($fp);
        }
    }

    private function command($fp, string $line, string $codes): string
    {
        fwrite($fp, $line . "\r\n");

        return $this->expect($fp, $codes);
    }

    private function expect($fp, string $codes): string
    {
        $response = '';

        while (($line = fgets($fp, 515)) !== false) {
            $response .= $line;

            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }

        if (!in_array(substr($response, 0, 3), explode(',', $codes), true)) {
            throw new \RuntimeException('Unexpected SMTP response: ' . trim($response));
        }

        return $response;
    }

    private function encodeHeader(string $text): string
    {
        return '=?UTF-8?B?' . base64_encode($text) . '?=';
    }
}