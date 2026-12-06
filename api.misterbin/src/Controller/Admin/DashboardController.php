<?php

namespace App\Controller\Admin;

use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Http\Attribute\IsGranted;

// The admin area is protected by the login form and ROLE_ADMIN (here and in
// security.yaml access_control), not by a hard-to-guess URL.
#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
#[IsGranted('ROLE_ADMIN')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        #[Autowire('%env(FRONT_URL)%')] private string $frontUrl,
    ) {
    }

    public function index(): Response
    {
        $adminUrlGenerator = $this->container->get(AdminUrlGeneratorInterface::class);

        return $this->redirect($adminUrlGenerator->setController(BinCrudController::class)->generateUrl());
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Api Misterbin');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkTo(BinCrudController::class, 'Gestion des bennes', 'fas fa-map-marker-alt');
        yield MenuItem::linkToUrl('Mister Bin', 'fas fa-wine-bottle', $this->frontUrl);
    }
}
