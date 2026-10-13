<?php

declare(strict_types=1);

namespace App\Security;

use App\EventSubscriber\LocalAdminAlias;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\DisabledException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class LocalAdminChecker implements UserCheckerInterface
{
    public function __construct(#[Autowire('%kernel.environment%')] private string $environment)
    {
    }

    public function checkPreAuth(UserInterface $user): void
    {
        if ('dev' !== $this->environment && LocalAdminAlias::EMAIL === $user->getUserIdentifier()) {
            throw new DisabledException('The local administrator is available only in development.');
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        $this->checkPreAuth($user);
    }
}
