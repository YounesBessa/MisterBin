<?php

namespace App\Controller;

use App\Entity\Bin;
use App\Repository\BinRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ApiVillesController extends AbstractController
{
    /**
     * All bins, public (the React map reads it; CORS is allowed for this route only).
     * The payload is the historical one: [{"id":1,"Name":"…","adress":"…","lat":"43.6","lon":"1.4"}]
     * (the "Name" key and lat/lon as strings are kept for compatibility).
     */
    #[Route('/getAllBin', name: 'getAllBin', methods: ['GET'])]
    public function getAllBin(BinRepository $binRepository): Response
    {
        $bins = array_map(static fn (Bin $bin) => [
            'id' => $bin->getId(),
            'Name' => $bin->getName(),
            'adress' => $bin->getAdress(),
            'lat' => $bin->getLat(),
            'lon' => $bin->getLon(),
        ], $binRepository->findBy([], ['id' => 'ASC']));

        $response = new JsonResponse($bins);
        $response->setEncodingOptions(\JSON_UNESCAPED_SLASHES);
        // The data changes at most once a day (open-data import): let browsers cache it briefly.
        $response->setPublic()->setMaxAge(300);

        return $response;
    }
}
