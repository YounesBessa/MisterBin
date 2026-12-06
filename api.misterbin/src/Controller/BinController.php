<?php

namespace App\Controller;

use App\Controller\Admin\BinCrudController;
use App\Controller\Admin\DashboardController;
use App\Service\BinImporter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class BinController extends AbstractController
{
    /**
     * Re-imports the bins from the Toulouse open data. It writes to the database, so it is
     * admin-only and POST-only with a CSRF token ("Importer les bennes" button in the admin).
     * The same import runs from the CLI with: php bin/console app:update-bins
     */
    #[Route('/updateBin', name: 'updateBin', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function updateBin(Request $request, BinImporter $importer, AdminUrlGenerator $adminUrlGenerator): Response
    {
        // Checked here rather than with #[IsCsrfTokenValid]: an invalid token then gives a 403
        // instead of a redirect to the login page (the admin is already logged in).
        if (!$this->isCsrfTokenValid('update-bin', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $newBinCreated = $importer->import();

        // Same payload as before for clients that ask for JSON.
        if ('json' === $request->getPreferredFormat()) {
            return new JsonResponse(['newBin' => $newBinCreated]);
        }

        $this->addFlash('success', sprintf('Import terminé : %d nouvelle(s) benne(s).', $newBinCreated));

        return $this->redirect($adminUrlGenerator
            ->setDashboard(DashboardController::class)
            ->setController(BinCrudController::class)
            ->generateUrl());
    }
}
