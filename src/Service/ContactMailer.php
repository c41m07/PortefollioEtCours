<?php

declare(strict_types=1);

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class ContactMailer
{
    public function __construct(
        private MailerInterface $mailer,
        #[Autowire('%env(CONTACT_FROM)%')] private string $from,
        #[Autowire('%env(CONTACT_TO)%')] private string $to,
        #[Autowire('%env(MAILER_DSN)%')] private string $dsn,
    ) {
    }

    public function send(array $data): void
    {
        if (!$this->from || !$this->to || str_starts_with($this->dsn, 'null:')) {
            throw new \RuntimeException('Contact transport is not configured.');
        }
        $this->mailer->send((new Email())->from($this->from)->to($this->to)
            ->replyTo($data['email'])->subject('Portfolio — nouvelle demande de contact')
            ->text("Nom : {$data['name']}\nE-mail : {$data['email']}\n\n{$data['message']}"));
    }
}
