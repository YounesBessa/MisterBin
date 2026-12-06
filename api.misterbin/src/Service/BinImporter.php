<?php

namespace App\Service;

use App\Entity\Bin;
use App\Repository\BinRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Synchronises the glass bins with an open-data feed (by default the "verre" collection points
 * of Toulouse Métropole).
 *
 * The feed is diffed by external id (the open-data id_cav, stored in Bin::$Name):
 *  - records that are not in the database yet are created,
 *  - known records get their address and coordinates updated,
 *  - imported bins that are no longer in the feed are removed.
 * Bins added by hand in the admin (imported = false) are never updated or removed.
 *
 * The source is BINS_SOURCE_URL: an http(s) URL or a local JSON file (relative to the project
 * directory). Three Opendatasoft shapes are understood: the v2.1 "exports/json" array (default),
 * the v2.1 "records" response ({"results": [...]}) and the v1 "records" response
 * ({"records": [{"fields": ..., "geometry": ...}]}). Each record needs id_cav (or recordid),
 * voie / numero_voie / code_postal / commune for the address, and geo_point_2d or a GeoJSON point.
 */
class BinImporter
{
    public const BUNDLED_SNAPSHOT = 'data/toulouse-verre.json';

    private const STREET_TYPES = [
        'All' => 'Allée', 'Allees' => 'Allées', 'Av' => 'Avenue', 'Bd' => 'Boulevard', 'Che' => 'Chemin',
        'Chem' => 'Chemin', 'Esp' => 'Esplanade', 'Imp' => 'Impasse', 'Pas' => 'Passage', 'Pl' => 'Place',
        'Rpt' => 'Rond-point', 'Rte' => 'Route', 'Tra' => 'Traverse',
    ];
    private const LOWERCASE_WORDS = ['De', 'Du', 'Des', 'La', 'Le', 'Les', 'Et', 'Sur', 'Aux', 'Au', "D'", "L'"];

    public function __construct(
        private EntityManagerInterface $manager,
        private BinRepository $binRepository,
        private HttpClientInterface $httpClient,
        #[Autowire('%env(BINS_SOURCE_URL)%')] private string $sourceUrl,
        #[Autowire('%kernel.project_dir%')] private string $projectDir,
    ) {
    }

    /**
     * @param string|null $source URL or file to import from (defaults to BINS_SOURCE_URL)
     *
     * @throws \RuntimeException when the feed cannot be read or contains no usable record
     */
    public function import(?string $source = null): ImportResult
    {
        $records = $this->parse($this->fetch($source ?? $this->sourceUrl));

        // An empty feed is far more likely to be an outage or a wrong URL than the city
        // removing every bin: refuse instead of deleting everything.
        if ([] === $records) {
            throw new \RuntimeException('The open-data feed contains no usable bin; nothing was changed.');
        }

        /** @var array<string, Bin> $existing */
        $existing = [];
        foreach ($this->binRepository->findBy(['imported' => true]) as $bin) {
            $existing[$bin->getName()] = $bin;
        }

        $created = $updated = 0;
        foreach ($records as $externalId => $record) {
            $bin = $existing[$externalId] ?? null;
            unset($existing[$externalId]);

            if (null === $bin) {
                $bin = (new Bin())->setName($externalId)->setImported(true);
                $this->manager->persist($bin);
                ++$created;
            } elseif ($bin->getAdress() === $record['address']
                && abs((float) $bin->getLat() - $record['lat']) < 1e-7
                && abs((float) $bin->getLon() - $record['lon']) < 1e-7) {
                continue;
            } else {
                ++$updated;
            }

            $bin->setAdress($record['address'])
                ->setLat((string) $record['lat'])
                ->setLon((string) $record['lon']);
        }

        // What is left was imported before but is no longer in the feed.
        foreach ($existing as $vanished) {
            $this->manager->remove($vanished);
        }

        $this->manager->flush();

        return new ImportResult($created, $updated, \count($existing), \count($records));
    }

    private function fetch(string $source): array
    {
        if ('' === trim($source)) {
            throw new \RuntimeException('BINS_SOURCE_URL is empty.');
        }

        if (preg_match('#^https?://#i', $source)) {
            $content = $this->httpClient->request('GET', $source, ['timeout' => 60])->getContent();
        } else {
            $path = str_starts_with($source, '/') || preg_match('#^[a-z]:[\\\\/]#i', $source)
                ? $source
                : $this->projectDir.'/'.$source;
            if (!is_file($path) || false === $content = file_get_contents($path)) {
                throw new \RuntimeException(sprintf('Cannot read the bins file "%s".', $source));
            }
        }

        try {
            $data = json_decode($content, true, flags: \JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new \RuntimeException('The open-data feed is not valid JSON.', previous: $e);
        }

        return \is_array($data) ? $data : [];
    }

    /**
     * @return array<string, array{address: string, lat: float, lon: float}> indexed by external id
     */
    private function parse(array $data): array
    {
        $rows = $data['results'] ?? $data['records'] ?? $data;
        $records = [];

        foreach ($rows as $row) {
            if (!\is_array($row)) {
                continue;
            }
            // v1 records nest the fields and the geometry.
            $fields = isset($row['fields']) && \is_array($row['fields']) ? $row['fields'] + $row : $row;

            if ('hors service' === mb_strtolower(trim((string) ($fields['etat_fonctionnement'] ?? '')))) {
                continue;
            }

            $id = (string) ($fields['id_cav'] ?? $fields['recordid'] ?? '');
            [$lon, $lat] = $this->coordinates($fields);
            if ('' === $id || null === $lat || null === $lon) {
                continue;
            }

            // ~1 cm precision is plenty for a map and keeps the JSON payload short.
            $records[$id] = [
                'address' => self::formatAddress($fields),
                'lat' => round($lat, 7),
                'lon' => round($lon, 7),
            ];
        }

        return $records;
    }

    /**
     * @return array{0: ?float, 1: ?float} [lon, lat]
     */
    private function coordinates(array $fields): array
    {
        $point = $fields['geo_point_2d'] ?? null;
        if (\is_array($point) && isset($point['lon'], $point['lat'])) {
            [$lon, $lat] = [$point['lon'], $point['lat']];
        } elseif (\is_array($point) && array_is_list($point) && 2 === \count($point)) {
            [$lat, $lon] = $point; // v1: [lat, lon]
        } elseif (isset($fields['geometry']['coordinates'][0], $fields['geometry']['coordinates'][1])) {
            [$lon, $lat] = $fields['geometry']['coordinates'];
        } else {
            return [null, null];
        }

        if (!is_numeric($lon) || !is_numeric($lat) || abs((float) $lat) > 90 || abs((float) $lon) > 180) {
            return [null, null];
        }

        return [(float) $lon, (float) $lat];
    }

    /**
     * "0007", "Rue Thérèse Avondo", 31200, "Toulouse" → "7 Rue Thérèse Avondo, 31200 Toulouse".
     */
    public static function formatAddress(array $fields): string
    {
        $number = ltrim(trim((string) ($fields['numero_voie'] ?? $fields['numero'] ?? '')), '0');
        if ('' !== $number && !preg_match('/^\d/', $number)) {
            $number = ''; // placeholders such as "NNNN"
        }

        $street = trim((string) ($fields['voie'] ?? ''));
        if ('' !== $street && mb_strtoupper($street) === $street) {
            // Upper-case records ("CHE DE LA FLAMBERE"): title case, small words in lower case.
            $words = explode(' ', mb_convert_case(mb_strtolower($street), \MB_CASE_TITLE));
            $street = implode(' ', array_map(
                static fn (string $word, int $i) => $i > 0 && \in_array($word, self::LOWERCASE_WORDS, true) ? mb_strtolower($word) : $word,
                $words,
                array_keys($words),
            ));
        }
        // Abbreviated street types ("Che", "Av", "Bd"...).
        $words = explode(' ', $street, 2);
        if (isset(self::STREET_TYPES[$words[0]])) {
            $words[0] = self::STREET_TYPES[$words[0]];
            $street = implode(' ', $words);
        }

        $city = trim(trim((string) ($fields['code_postal'] ?? '')).' '.trim((string) ($fields['commune'] ?? '')));

        $line = trim($number.' '.$street);
        $address = implode(', ', array_filter([$line, $city], static fn (string $part) => '' !== $part));

        return '' !== $address ? $address : 'Adresse inconnue';
    }
}
