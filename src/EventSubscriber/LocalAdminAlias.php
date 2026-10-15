<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::REQUEST, priority: 9)]
final class LocalAdminAlias
{
    public const EMAIL = 'admin@portfolio.localhost';

    public function __construct(#[Autowire('%kernel.environment%')] private string $environment)
    {
    }

    public function __invoke(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if ('dev' !== $this->environment || !$event->isMainRequest() || 'app_login' !== $request->attributes->get('_route') || !$request->isMethod('POST')) {
            return;
        }
        if ('admin' === $request->request->get('_username')) {
            $request->request->set('_username', self::EMAIL);
        }
    }
}
