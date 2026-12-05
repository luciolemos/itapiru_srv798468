<?php

declare(strict_types=1);

namespace App\Infrastructure\Notification;

use PHPMailer\PHPMailer\PHPMailer;
use Psr\Log\LoggerInterface;
use Throwable;

final class ContactMailer
{
    /** @var array<string, string> */
    private array $config;

    /** @param array<string, string> $config */
    public function __construct(array $config, private LoggerInterface $logger)
    {
        $this->config = $config;
    }

    public function send(string $name, string $email, string $subject, string $message): bool
    {
        foreach (['host', 'username', 'password', 'fromAddress', 'toAddress'] as $key) {
            if (($this->config[$key] ?? '') === '') {
                $this->logger->error('Contact email is not configured.', ['missing' => $key]);
                return false;
            }
        }

        try {
            $mailer = new PHPMailer(true);
            $mailer->isSMTP();
            $mailer->Host = $this->config['host'];
            $mailer->Port = max(1, (int) ($this->config['port'] ?? '465'));
            $mailer->SMTPAuth = true;
            $mailer->Username = $this->config['username'];
            $mailer->Password = $this->config['password'];
            $mailer->SMTPSecure = $mailer->Port === 465
                ? PHPMailer::ENCRYPTION_SMTPS
                : PHPMailer::ENCRYPTION_STARTTLS;
            $mailer->CharSet = PHPMailer::CHARSET_UTF8;
            $mailer->setFrom($this->config['fromAddress'], $this->config['fromName'] ?: 'Itapiru - Contato');
            $mailer->addAddress($this->config['toAddress']);
            $mailer->addReplyTo($email, $name);
            $mailer->isHTML(true);
            $mailer->Subject = '[Itapiru] ' . $subject;
            $mailer->Body = $this->htmlBody($name, $email, $message);
            $mailer->AltBody = sprintf("Nome: %s\nE-mail: %s\n\n%s", $name, $email, $message);
            $mailer->send();

            return true;
        } catch (Throwable $exception) {
            $this->logger->error('Contact email delivery failed.', [
                'exception' => $exception->getMessage(),
            ]);

            return false;
        }
    }

    private function htmlBody(string $name, string $email, string $message): string
    {
        $escape = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return sprintf(
            '<h1>Nova mensagem pelo Itapiru</h1>'
            . '<p><strong>Nome:</strong> %s</p>'
            . '<p><strong>E-mail:</strong> %s</p>'
            . '<p><strong>Mensagem:</strong></p><p>%s</p>',
            $escape($name),
            $escape($email),
            nl2br($escape($message))
        );
    }
}
