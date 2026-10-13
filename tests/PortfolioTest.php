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
        Fixtures\ProjectFixture::load($this->em);
    }

    protected function tearDown(): void
    {
        if ($this->em->getConnection()->isTransactionActive()) {
            $this->em->getConnection()->rollBack();
        }
        parent::tearDown();
    }

    public function testHomeLinksToExternalProjectAndKeepsOptionalCaseStudy(): void
    {
        $this->browser->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(1, 'h1');
        self::assertSelectorExists('nav a.nav-login[href="/connexion"]');
        self::assertSelectorCount(3, '.project-card');
        self::assertSelectorExists('form input[name="contact[_token]"]');
        self::assertSelectorExists('.project-card h3 a[href="http://external-project.localhost"]');
        self::assertSelectorExists('.project-detail-link[href="/projets/test-alpha"]');
        $this->browser->request('GET', '/projets/test-alpha');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Test Alpha');
        self::assertSelectorExists('#architecture');
    }

    public function testAdminOverviewAndGalleryIncludeProjectCovers(): void
    {
        $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'test-alpha']);
        $project->setFeaturedImage('/images/memory-game.jpg');
        $user = (new User())->setEmail('gallery-admin@example.test')->setPassword('test-only');
        $this->em->persist($user);
        $this->em->flush();
        $this->browser->loginUser($user);
        $this->browser->request('GET', '/admin');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(4, '.admin-stat');
        self::assertSelectorExists('.admin-media-card img[src="/images/memory-game.jpg"]');
        $this->browser->request('GET', '/admin/project-image');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#covers-title', 'Images de couverture');
        self::assertSelectorExists('.admin-media-card img[src="/images/memory-game.jpg"]');
        self::assertSelectorTextContains('.admin-media-caption', 'Test Alpha');
        $this->browser->click($this->browser->getCrawler()->filter('.admin-media-card a')->link());
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="Project[title]"][value="Test Alpha"]');
    }

    public function testProjectCoverUploadSurvivesEditingWithoutAnotherUpload(): void
    {
        $user = (new User())->setEmail('cover-admin@example.test')->setPassword('test-only');
        $this->em->persist($user);
        $this->em->flush();
        $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'test-alpha']);
        $this->browser->loginUser($user);
        $path = '/admin/project/'.$project->getId().'/edit';
        $this->browser->request('GET', $path);
        $this->browser->submitForm('Save changes', ['Project[featuredImage][file]' => __DIR__.'/Fixtures/pixel.png']);
        self::assertResponseRedirects();
        $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'test-alpha']);
        $cover = $project->getFeaturedImage();
        self::assertStringStartsWith('uploads/', $cover);
        try {
            self::assertFileExists(dirname(__DIR__).'/public/'.$cover);
            $this->browser->request('GET', $path);
            $this->browser->submitForm('Save changes', ['Project[summary]' => 'Edited while keeping the uploaded cover.']);
            self::assertResponseRedirects();
            $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'test-alpha']);
            self::assertSame($cover, $project->getFeaturedImage());
        } finally {
            unlink(dirname(__DIR__).'/public/'.$cover);
        }
    }

    public function testUnpublishedProjectIsHiddenEverywhere(): void
    {
        $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'test-alpha']);
        $project->setIsPublished(false);
        $this->em->flush();
        $this->browser->request('GET', '/projets/test-alpha');
        self::assertResponseStatusCodeSame(404);
        $this->browser->request('GET', '/');
        self::assertSelectorCount(2, '.project-card');
        $this->browser->request('GET', '/sitemap.xml');
        self::assertStringNotContainsString('test-alpha', $this->browser->getResponse()->getContent());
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
        $this->browser->submitForm('Create', ['Project[title]' => 'Functional project', 'Project[slug]' => 'functional-project', 'Project[summary]' => 'Project created through the admin form.', 'Project[category]' => (string) $this->em->getRepository(\App\Entity\Category::class)->findOneBy(['slug' => 'front-end'])->getId(), 'Project[displayOrder]' => '5', 'Project[isPublished]' => true, 'Project[demoUrl]' => 'https://example.test/functional-project']);
        self::assertResponseRedirects();
        $this->browser->request('GET', '/projets/functional-project');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Functional project');
        $this->browser->request('GET', '/');
        self::assertSelectorExists('.project-card h3 a[href="https://example.test/functional-project"]');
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
        $this->browser->submitForm('Create', ['ProjectImage[project]' => (string) $this->em->getRepository(Project::class)->findOneBy(['slug' => 'test-alpha'])->getId(), 'ProjectImage[altText]' => 'Test gallery capture', 'ProjectImage[displayOrder]' => 0, 'ProjectImage[imagePath][file]' => __DIR__.'/Fixtures/pixel.png']);
        self::assertResponseRedirects();
        $image = $this->em->getRepository(\App\Entity\ProjectImage::class)->findOneBy(['altText' => 'Test gallery capture']);
        self::assertNotNull($image);
        self::assertStringStartsWith('uploads/', $image->getImagePath());
        self::assertFileExists(dirname(__DIR__).'/public/'.$image->getImagePath());
        $this->browser->request('GET', '/projets/test-alpha');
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

    public function testPublishedProjectRequiresSafeExternalUrl(): void
    {
        $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'test-alpha']);
        $validator = self::getContainer()->get(\Symfony\Component\Validator\Validator\ValidatorInterface::class);
        $project->setDemoUrl(null);
        self::assertCount(1, $validator->validate($project));
        $project->setDemoUrl('javascript:alert(1)');
        self::assertGreaterThan(0, count($validator->validate($project)));
        $project->setDemoUrl('http://localhost/');
        self::assertCount(0, $validator->validate($project));
        $project->setDemoUrl('http://orvion.localhost');
        self::assertCount(0, $validator->validate($project));
        $project->setIsPublished(false)->setDemoUrl(null);
        self::assertCount(0, $validator->validate($project));
    }

    public function testEmptyCatalogueAndProjectsWithoutLinks(): void
    {
        foreach ($this->em->getRepository(Project::class)->findAll() as $project) {
            $project->setDemoUrl(null);
        }
        $this->em->flush();
        $this->browser->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorCount(0, '.project-card');
        self::assertSelectorTextContains('#projects', 'Les projets seront présentés ici prochainement.');
    }

    public function testRestoringExamplesPreservesContentAndKeepsDrafts(): void
    {
        $root = sys_get_temp_dir().'/portfolio-restore-test-'.bin2hex(random_bytes(8));
        $archive = $root.'/archive';
        mkdir($archive.'/files/public/images', 0700, true);
        copy(__DIR__.'/Fixtures/pixel.png', $archive.'/files/public/images/restored.png');
        $connection = $this->em->getConnection();
        $row = $connection->fetchAssociative('SELECT * FROM project WHERE slug = ?', ['test-alpha']);
        $row['slug'] = 'restored-fixture';
        $row['featured_image'] = '/images/restored.png';
        $data = ['version' => 1, 'projects' => [$row], 'categories' => $connection->fetchAllAssociative('SELECT * FROM category'), 'technologies' => [], 'project_images' => [], 'project_technology' => []];
        file_put_contents($archive.'/projects.json', json_encode($data, JSON_THROW_ON_ERROR));
        $tester = new \Symfony\Component\Console\Tester\CommandTester(new \App\Command\RestoreProjectExamplesCommand($this->em, $root.'/destination'));
        try {
            self::assertSame(0, $tester->execute(['archive' => $archive]));
            $restored = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'restored-fixture']);
            self::assertNotNull($restored);
            self::assertFalse($restored->isPublished());
            self::assertFileExists($root.'/destination/public/images/restored.png');
            self::assertSame(0, $tester->execute(['archive' => $archive]));
            self::assertCount(4, $this->em->getRepository(Project::class)->findAll());
        } finally {
            (new \Symfony\Component\Filesystem\Filesystem())->remove($root);
        }
    }

    public function testApplicationCatalogImportIsIdempotentAndPreservesAdminEdits(): void
    {
        $tester = new \Symfony\Component\Console\Tester\CommandTester(new \App\Command\ImportProjectCatalogCommand(
            $this->em,
            self::getContainer()->get(\Symfony\Component\String\Slugger\SluggerInterface::class),
            self::getContainer()->get(\Symfony\Component\Validator\Validator\ValidatorInterface::class),
            dirname(__DIR__),
        ));
        self::assertSame(0, $tester->execute([]));
        self::assertCount(7, $this->em->getRepository(Project::class)->findAll());
        $project = $this->em->getRepository(Project::class)->findOneBy(['slug' => 'vite-gourmand']);
        self::assertSame('http://localhost/', $project->getDemoUrl());
        $project->setSummary('Administrator custom summary.');
        $this->em->flush();
        self::assertSame(0, $tester->execute([]));
        self::assertCount(7, $this->em->getRepository(Project::class)->findAll());
        self::assertSame('Administrator custom summary.', $project->getSummary());
    }
}
