<?php

namespace App\Controller\Admin;

use App\Entity\Bin;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGeneratorInterface;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admincGAJygygzuApWLGGnuRSmyxRxQbRjgQPrvBiXrsEBXzjPSJaqDAGLbGVxfuyVRcT', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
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
        yield MenuItem::linkToUrl('Mister Bin', 'fas fa-wine-bottle', 'http://localhost:3000');
    }
}
