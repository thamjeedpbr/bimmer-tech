<?php

namespace App\Controller\Admin;

use App\Repository\SoftwareVersionRepository;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly SoftwareVersionRepository $repository,
    ) {
    }

    public function index(): Response
    {
        return $this->render('admin/dashboard.html.twig', [
            'totalCount' => $this->repository->count([]),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('BimmerTech Firmware Admin')
            ->setFaviconPath('favicon.ico');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Dashboard', 'fa fa-home');
        yield MenuItem::linkTo(SoftwareVersionCrudController::class, 'Software Versions', 'fa fa-microchip');
        yield MenuItem::linkToUrl('View Download Page', 'fa fa-external-link', '/carplay/software-download')
            ->setLinkTarget('_blank');
        yield MenuItem::linkToUrl('Export JSON', 'fa fa-download', '/admin/export/softwareversions');
    }
}
