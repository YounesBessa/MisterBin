<?php

namespace App\Controller;

use App\Controller\Admin\BinCrudController;
use App\Controller\Admin\DashboardController;
use App\Service\BinImporter;
use EasyCorp\Bundle\EasyAdminBundle\Router\AdminUrlGenerator;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface as HttpClientException;

class BinController extends AbstractController
{
    /**
     * Synchronises the bins with the open data (BINS_SOURCE_URL). It writes to the database, so it
     * is admin-only and POST-only with a CSRF token ("Importer les bennes" button in the admin).
     * The same import runs from the CLI with: php bin/console app:update-bins
     */
    #[Route('/updateBin', name: 'updateBin', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function updateBin(Request $request, BinImporter $importer, AdminUrlGenerator $adminUrlGenerator, LoggerInterface $logger): Response
    {
        // Checked here rather than with #[IsCsrfTokenValid]: an invalid token then gives a 403
        // instead of a redirect to the login page (the admin is already logged in).
        if (!$this->isCsrfTokenValid('update-bin', $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $wantsJson = 'json' === $request->getPreferredFormat();

        try {
            $result = $importer->import();
        } catch (\RuntimeException|HttpClientException $e) {
            $logger->error('Open-data import failed: {message}', ['message' => $e->getMessage(), 'exception' => $e]);
            if ($wantsJson) {
                return new JsonResponse(['error' => 'Import failed: '.$e->getMessage()], Response::HTTP_BAD_GATEWAY);
            }
            $this->addFlash('danger', 'Import impossible : '.$e->getMessage());
        }

        if (isset($result) && $wantsJson) {
            // "newBin" is the historical key; the other counters were added with the sync fix.
            return new JsonResponse([
                'newBin' => $result->created,
                'updated' => $result->updated,
                'removed' => $result->removed,
                'total' => $result->inFeed,
            ]);
        }

        if (isset($result)) {
            $this->addFlash('success', 'Import terminé. '.$result->summary());
        }

        return $this->redirect($adminUrlGenerator
            ->setDashboard(DashboardController::class)
            ->setController(BinCrudController::class)
            ->generateUrl());
    }
}
