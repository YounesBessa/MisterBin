<?php

namespace App\Service;

use App\Entity\Bin;
use App\Repository\BinRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Imports the glass bins ("Récup'verre") from the Toulouse Métropole open data.
 *
 * Used by the admin dashboard (POST /updateBin) and by the app:update-bins command.
 * The logic is the one of the former GET /updateBin action, unchanged.
 */
class BinImporter
{
    private const SOURCE_URL = 'https://data.toulouse-metropole.fr/api/records/1.0/search/?dataset=points-dapport-volontaire-dechets-et-moyens-techniques&q=&lang=fr&rows=10000&refine.flux=R%C3%A9cup%27verre';

    public function __construct(
        private EntityManagerInterface $manager,
        private BinRepository $binRepository,
        private HttpClientInterface $httpClient,
    ) {
    }

    /**
     * @return int the number of new bins
     */
    public function import(): int
    {
        $raw = $this->httpClient->request('GET', self::SOURCE_URL);
        $jsonAPI = json_decode($raw->getContent(), true);
        $content = $jsonAPI['records'];
        $newBinCreated = 0;

        foreach ($content as $item) {
            $existingBin = $this->binRepository->findOneBy([
                'Name' => $item['recordid'],
            ]);

            if (empty($existingBin) || is_null($existingBin)) {
                $newBin = new Bin();
                $newBin->setName($item['recordid']);
                if (empty($item['fields']['voie']) || $item['fields']['voie'] == '') {
                    $item['fields']['voie'] = 'Rue inconnue';
                }
                if (empty($item['fields']['numero']) || $item['fields']['numero'] == '') {
                    $item['fields']['numero'] = 'Numero inconnu';
                }

                $newBin->setAdress($item['fields']['numero'] . ', ' . $item['fields']['voie']);
                $newBin->setLon($item['geometry']['coordinates'][0]);
                $newBin->setLat($item['geometry']['coordinates'][1]);
                $newBinCreated++;
                $this->manager->persist($newBin);
            } else {
                $apiRecordsID = array_column($content, 'recordid');
                if (!in_array($existingBin->getName(), $apiRecordsID)) {
                    $this->manager->remove($existingBin);
                } else {
                    if ($existingBin->getLat() != $item['geometry']['coordinates'][1]) {
                        $existingBin->setLat($item['geometry']['coordinates'][1]);
                    }
                    if ($existingBin->getLon() != $item['geometry']['coordinates'][0]) {
                        $existingBin->setLon($item['geometry']['coordinates'][0]);
                    }
                }
            }
        }

        $this->manager->flush();

        return $newBinCreated;
    }
}
