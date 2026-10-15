<?php

declare(strict_types=1);

namespace App\Controller;

use App\Form\ContactType;
use App\Repository\ProjectRepository;
use App\Service\ContactMailer;
use App\Service\Profile;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\RateLimiter\RateLimiterFactory;
use Symfony\Component\Routing\Attribute\Route;

final class PortfolioController extends AbstractController
{
    #[Route('/', name: 'app_home', methods: ['GET', 'POST'])]
    public function index(Request $request, ProjectRepository $projects, Profile $profile, ContactMailer $mailer,
        #[Autowire(service: 'limiter.contact')] RateLimiterFactory $limiter, LoggerInterface $logger): Response
    {
        $form = $this->createForm(ContactType::class);
        $form->handleRequest($request);
        $status = 200;
        if ($form->isSubmitted()) {
            if (!$limiter->create($request->getClientIp() ?? 'unknown')->consume()->isAccepted()) {
                $form->addError(new FormError('Trop de demandes. Réessayez dans 15 minutes.'));
                $status = 429;
            } elseif ($form->isValid()) {
                try {
                    $mailer->send($form->getData());
                    $this->addFlash('success', 'Votre message a été envoyé. Merci pour votre prise de contact !');

                    return $this->redirectToRoute('app_home', ['_fragment' => 'contact'], 303);
                } catch (\Throwable $exception) {
                    // Ne pas journaliser le message ni les coordonnées du visiteur.
                    $logger->error('Portfolio contact delivery failed.', ['exception_type' => $exception::class]);
                    $form->addError(new FormError('L’envoi est indisponible pour le moment. Votre message n’a pas été envoyé.'));
                    $status = 503;
                }
            } else {
                $status = 422;
            }
        }

        return $this->render('portfolio/index.html.twig', ['projects' => $projects->findPublished(), 'profile' => $profile->data(), 'contact' => $form], new Response(status: $status));
    }

    #[Route('/projets/{slug}', name: 'app_project', methods: ['GET'], requirements: ['slug' => '[a-z0-9-]+'])]
    public function project(string $slug, ProjectRepository $projects, Profile $profile): Response
    {
        $project = $projects->findOneBy(['slug' => $slug, 'isPublished' => true]);
        if (!$project) {
            throw $this->createNotFoundException();
        }

        return $this->render('portfolio/project.html.twig', ['project' => $project, 'projects' => $projects->findPublished(), 'profile' => $profile->data()]);
    }

    #[Route('/mentions-legales', name: 'app_legal', methods: ['GET'])]
    public function legal(Profile $profile): Response
    {
        return $this->render('portfolio/legal.html.twig', ['profile' => $profile->data()]);
    }

    #[Route('/sitemap.xml', name: 'app_sitemap', methods: ['GET'])]
    public function sitemap(ProjectRepository $projects): Response
    {
        return $this->render('portfolio/sitemap.xml.twig', ['projects' => $projects->findPublished()], new Response(headers: ['Content-Type' => 'application/xml']));
    }

    #[Route('/robots.txt', name: 'app_robots', methods: ['GET'])]
    public function robots(): Response
    {
        return new Response("User-agent: *\nDisallow: /admin\nDisallow: /connexion\nSitemap: ".$this->generateUrl('app_sitemap', [], 0)."\n", headers: ['Content-Type' => 'text/plain']);
    }
}
