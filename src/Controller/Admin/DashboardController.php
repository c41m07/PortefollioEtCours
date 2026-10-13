<?php

declare(strict_types=1);

namespace App\Controller\Admin;

use App\Service\AdminOverview;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
final class DashboardController extends AbstractDashboardController
{
    public function __construct(private AdminOverview $overview)
    {
    }

    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', ['statistics' => $this->overview->statistics(), 'covers' => $this->overview->covers()]);
    }

    public function configureAssets(): Assets
    {
        return Assets::new()->addWebpackEncoreEntry('admin');
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()->setTitle('Kévin · Portfolio')->setLocales(['fr'])->setDefaultColorScheme('dark');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToRoute('Vue d’ensemble', 'fa fa-house', 'admin');
        yield MenuItem::section('Contenu du portfolio');
        yield MenuItem::linkTo(ProjectCrudController::class, 'Projets', 'fa fa-code');
        yield MenuItem::linkTo(TechnologyCrudController::class, 'Technologies', 'fa fa-layer-group');
        yield MenuItem::linkTo(CategoryCrudController::class, 'Catégories', 'fa fa-folder');
        yield MenuItem::linkTo(ProjectImageCrudController::class, 'Galerie d’images', 'fa fa-image');
        yield MenuItem::linkToRoute('Voir le portfolio', 'fa fa-arrow-up-right-from-square', 'app_home');
    }
}
