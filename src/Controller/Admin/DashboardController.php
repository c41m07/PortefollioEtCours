<?php

declare(strict_types=1);
namespace App\Controller\Admin;
use App\Entity\{Project, Technology, Category, ProjectImage};
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\{Dashboard, MenuItem};
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractDashboardController
{
    public function index(): Response
    {
        return $this->redirect($this->container->get(AdminUrlGenerator::class)->setController(ProjectCrudController::class)->generateUrl());
    }
    public function configureDashboard(): Dashboard { return Dashboard::new()->setTitle('Kévin · Portfolio')->setLocales(['fr']); }
    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToCrud('Projets', 'fa fa-code', Project::class);
        yield MenuItem::linkToCrud('Technologies', 'fa fa-layer-group', Technology::class);
        yield MenuItem::linkToCrud('Catégories', 'fa fa-folder', Category::class);
        yield MenuItem::linkToCrud('Galerie d’images', 'fa fa-image', ProjectImage::class);
        yield MenuItem::linkToRoute('Voir le portfolio', 'fa fa-arrow-up-right-from-square', 'app_home');
    }
}
