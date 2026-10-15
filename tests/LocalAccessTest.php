<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use App\EventSubscriber\LocalAdminAlias;
use App\Security\LocalAdminChecker;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Security\Core\Exception\DisabledException;

final class LocalAccessTest extends KernelTestCase
{
    public function testAliasWorksOnlyForDevelopmentLogin(): void
    {
        self::bootKernel();
        $request = Request::create('/connexion', 'POST', ['_username' => 'admin']);
        $request->attributes->set('_route', 'app_login');
        $event = new RequestEvent(self::$kernel, $request, HttpKernelInterface::MAIN_REQUEST);
        (new LocalAdminAlias('prod'))($event);
        self::assertSame('admin', $request->request->get('_username'));
        (new LocalAdminAlias('dev'))($event);
        self::assertSame(LocalAdminAlias::EMAIL, $request->request->get('_username'));
    }

    public function testLocalAccountIsDisabledInProduction(): void
    {
        self::bootKernel();
        $user = (new User())->setEmail(LocalAdminAlias::EMAIL);
        (new LocalAdminChecker('dev'))->checkPreAuth($user);
        $this->expectException(DisabledException::class);
        (new LocalAdminChecker('prod'))->checkPreAuth($user);
    }

    public function testNormalAdministratorIsNotAffected(): void
    {
        self::bootKernel();
        $user = (new User())->setEmail('owner@example.test');
        $checker = new LocalAdminChecker('prod');
        $checker->checkPreAuth($user);
        $checker->checkPostAuth($user);
        self::assertSame(['ROLE_ADMIN'], $user->getRoles());
    }
}
