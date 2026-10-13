<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\Project;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class PortfolioTest extends WebTestCase
{
    private $browser;
    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->browser = self::createClient();
        $this->browser->disableReboot();
        $this->em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em->getConnection()->beginTransaction();
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testHomeAndProjectCaseStudy(): void
    {
        $this->browser->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'h1');
        self::assertSelectorCount(3, '.project-card');
        self::assertSelectorExists('form input[name="contact[_token]"]');
        $this->browser->clickLink('Todo list ↗');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Todo list');
        self::assertSelectorExists('#architecture');
    }

    public function testUnpublishedProjectIsHiddenEverywhere(): void
    {
        $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'todo-list']);
        $project->setIsPublished(false);
        $this->em->flush();
        $this->browser->request('GET', '/projets/todo-list');
        self::assertResponseStatusCodeSame(404);
        $this->browser->request('GET', '/');
        self::assertSelectorCount(2, '.project-card');
        $this->browser->request('GET', '/sitemap.xml');
        self::assertStringNotContainsString('todo-list', $this->browser->getResponse()->getContent());
    }

    public function testSeoAndLegalPages(): void
    {
        foreach (['/mentions-legales', '/sitemap.xml', '/robots.txt'] as $path) {
            $this->browser->request('GET', $path);
            self::assertResponseIsSuccessful();
        }
        $this->browser->request('GET', '/projets/missing');
        self::assertResponseStatusCodeSame(404);
    }

    public function testAdminRequiresAuthentication(): void
    {
        foreach (['/admin', '/admin/project', '/admin/project/new', '/admin/technology', '/admin/category', '/admin/project-image'] as $path) {
            $this->browser->request('GET', $path);
            self::assertResponseRedirects('/connexion');
        }
    }

    public function testContactRejectsInvalidDataAndCsrf(): void
    {
        $this->browser->request('POST', '/', ['contact' => ['name' => '', 'email' => 'invalid', 'message' => 'short', 'consent' => '1', '_token' => 'invalid']]);
        self::assertResponseStatusCodeSame(422);
        self::assertSelectorExists('.alert-danger');
    }

    public function testContactDoesNotSimulateSuccessWithoutSmtp(): void
    {
        $this->browser->request('GET', '/');
        $this->browser->submitForm('Envoyer mon message ↗', ['contact[name]' => 'Test visitor', 'contact[email]' => 'visitor@example.test', 'contact[message]' => 'A sufficiently long message for the portfolio.', 'contact[consent]' => true]);
        self::assertResponseStatusCodeSame(503);
        self::assertSelectorTextContains('form', 'Votre message n’a pas été envoyé');
    }

    public function testHoneypotAndRateLimit(): void
    {
        $this->browser->request('GET', '/', server: ['REMOTE_ADDR' => '192.0.2.55']);
        $this->browser->submitForm('Envoyer mon message ↗', ['contact[name]' => 'Bot', 'contact[email]' => 'bot@example.test', 'contact[message]' => 'A sufficiently long message for the portfolio.', 'contact[website]' => 'spam', 'contact[consent]' => true], serverParameters: ['REMOTE_ADDR' => '192.0.2.55']);
        self::assertResponseStatusCodeSame(422);
        for ($i = 0; $i < 4; ++$i) {
            $this->browser->request('POST', '/', ['contact' => ['_token' => 'invalid']], server: ['REMOTE_ADDR' => '192.0.2.56']);
        }
        self::assertResponseStatusCodeSame(429);
    }

    public function testAdministratorCanCreateAndPublishProject(): void
    {
        $this->browser->catchExceptions(false);
        $user = (new User())->setEmail('admin-test@example.test')->setPassword('not-used-for-login-user');
        $this->em->persist($user);
        $this->em->flush();
        $this->browser->loginUser($user);
        $this->browser->request('GET', '/admin/project/new');
        self::assertResponseIsSuccessful();
        $this->browser->submitForm('Create', ['Project[title]' => 'Functional project', 'Project[slug]' => 'functional-project', 'Project[summary]' => 'Project created through the admin form.', 'Project[category]' => '1', 'Project[displayOrder]' => '5', 'Project[isPublished]' => true]);
        self::assertResponseRedirects();
        $this->browser->request('GET', '/projets/functional-project');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Functional project');
    }

    public function testAdminImageUploadAndGallery(): void
    {
        $this->browser->catchExceptions(false);
        $user = (new User())->setEmail('images-admin@example.test')->setPassword('test-only');
        $this->em->persist($user);
        $this->em->flush();
        $this->browser->loginUser($user);
        $this->browser->request('GET', '/admin/project-image/new');
        self::assertResponseIsSuccessful();
        $this->browser->submitForm('Create', ['ProjectImage[project]' => '1', 'ProjectImage[altText]' => 'Test gallery capture', 'ProjectImage[displayOrder]' => 0, 'ProjectImage[imagePath][file]' => dirname(__DIR__).'/public/images/todo.webp']);
        self::assertResponseRedirects();
        $image = $this->em->getRepository(\App\Entity\ProjectImage::class)->findOneBy(['altText' => 'Test gallery capture']);
        self::assertNotNull($image);
        self::assertStringStartsWith('uploads/', $image->getImagePath());
        self::assertFileExists(dirname(__DIR__).'/public/'.$image->getImagePath());
        $this->browser->request('GET', '/projets/todo-list');
        self::assertSelectorExists('img[alt="Test gallery capture"]');
        unlink(dirname(__DIR__).'/public/'.$image->getImagePath());
    }

    public function testLoginAndCsrfProtectedLogout(): void
    {
        $user = (new User())->setEmail('login-admin@example.test');
        $hasher = self::getContainer()->get(\Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface::class);
        $user->setPassword($hasher->hashPassword($user, 'test-password-only-1234'));
        $this->em->persist($user);
        $this->em->flush();
        $this->browser->request('GET', '/connexion');
        $this->browser->submitForm('Se connecter', ['_username' => $user->getEmail(), '_password' => 'test-password-only-1234']);
        self::assertResponseRedirects('http://localhost/admin');
        $this->browser->request('GET', '/admin/project');
        self::assertResponseIsSuccessful();
        $this->browser->submitForm('Se déconnecter');
        self::assertResponseRedirects('/');
        $this->browser->request('GET', '/admin');
        self::assertResponseRedirects('/connexion');
    }

    public function testContactSuccessWithMailerEvents(): void
    {
        $sent = [];
        $dispatcher = new \Symfony\Component\EventDispatcher\EventDispatcher();
        $dispatcher->addListener(\Symfony\Component\Mailer\Event\SentMessageEvent::class, static function ($event) use (&$sent): void { $sent[] = $event->getMessage(); });
        $transport = new \Symfony\Component\Mailer\Transport\NullTransport($dispatcher);
        $mailer = new \App\Service\ContactMailer(new \Symfony\Component\Mailer\Mailer($transport), 'portfolio@example.test', 'owner@example.test', 'smtp://configured.test');
        self::getContainer()->set(\App\Service\ContactMailer::class, $mailer);
        $this->browser->request('GET', '/', server: ['REMOTE_ADDR' => '192.0.2.99']);
        $this->browser->submitForm('Envoyer mon message ↗', ['contact[name]' => 'Delivery test', 'contact[email]' => 'visitor@example.test', 'contact[message]' => 'A successful contact submission test message.', 'contact[consent]' => true], serverParameters: ['REMOTE_ADDR' => '192.0.2.99']);
        self::assertResponseRedirects('/#contact', 303);
        self::assertCount(1, $sent);
        self::assertSame('visitor@example.test', $sent[0]->getOriginalMessage()->getReplyTo()[0]->getAddress());
        $this->browser->followRedirect();
        self::assertSelectorTextContains('[role="status"]', 'Votre message a été envoyé');
    }
}
