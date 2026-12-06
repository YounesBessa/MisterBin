<?php

namespace App\Tests\Service;

use App\Entity\Bin;
use App\Repository\BinRepository;
use App\Service\BinImporter;
use App\Tests\DatabaseTestTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class BinImporterTest extends KernelTestCase
{
    use DatabaseTestTrait;

    private EntityManagerInterface $em;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->em = self::resetDatabase();
    }

    public function testSyncCreatesUpdatesAndRemovesByExternalId(): void
    {
        self::createBin($this->em, 'known-moved', 'old address', 43.0, 1.0);
        self::createBin($this->em, 'known-same', '4 Place Antonin Froidure, 31200 Toulouse', 43.629088, 1.449856);
        self::createBin($this->em, 'vanished', 'gone from the feed', 43.5, 1.5);
        self::createBin($this->em, 'added-by-hand', 'manual bin', 43.6, 1.4, imported: false);
        self::createBin($this->em, 'broken', 'now out of service', 43.60, 1.45);

        $result = $this->importer()->import('tests/Fixtures/feed-v21.json');

        $this->assertSame(1, $result->created, 'brand-new is created');
        $this->assertSame(1, $result->updated, 'known-moved is updated, known-same is unchanged');
        $this->assertSame(2, $result->removed, '"vanished" and the out-of-service bin are removed');
        $this->assertSame(3, $result->inFeed, 'out-of-service and invalid records are skipped');

        $bins = $this->binsByName();
        $this->assertSame(['added-by-hand', 'brand-new', 'known-moved', 'known-same'], array_keys($bins));
        $this->assertSame('7 Rue Therese Avondo, 31200 Toulouse', $bins['known-moved']->getAdress());
        $this->assertEqualsWithDelta(43.647547, (float) $bins['known-moved']->getLat(), 1e-6);
        $this->assertSame('Rue de Gaillac, 31500 Toulouse', $bins['brand-new']->getAdress());
        $this->assertTrue($bins['brand-new']->isImported());
        $this->assertFalse($bins['added-by-hand']->isImported(), 'bins added in the admin are never touched');
    }

    public function testSecondImportOfTheSameFeedChangesNothing(): void
    {
        $this->importer()->import('tests/Fixtures/feed-v21.json');
        $result = $this->importer()->import('tests/Fixtures/feed-v21.json');

        $this->assertSame([0, 0, 0], [$result->created, $result->updated, $result->removed]);
    }

    public function testEmptyFeedIsRefusedAndKeepsTheData(): void
    {
        self::createBin($this->em, 'kept', 'still here', 43.6, 1.4);
        $importer = $this->importer(new MockHttpClient(new MockResponse('{"records": []}')));

        try {
            $importer->import('https://example.test/feed');
            $this->fail('An empty feed must be refused.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('no usable bin', $e->getMessage());
        }

        $this->assertSame(['kept'], array_keys($this->binsByName()));
    }

    public function testReadsTheOpendatasoftV1RecordsFormatOverHttp(): void
    {
        $json = file_get_contents(self::getContainer()->getParameter('kernel.project_dir').'/tests/Fixtures/feed-v1.json');
        $importer = $this->importer(new MockHttpClient(new MockResponse($json)));

        $result = $importer->import('https://example.test/v1');

        $this->assertSame(1, $result->created);
        $bin = $this->binsByName()['v1-bin'];
        $this->assertSame('12 Rue Alsace-Lorraine, 31000 Toulouse', $bin->getAdress());
        $this->assertSame('43.6041', $bin->getLat());
        $this->assertSame('1.4466', $bin->getLon());
    }

    public function testFormatsUpperCaseAbbreviatedAddresses(): void
    {
        $this->assertSame('12 Chemin de la Flambère, 31300 Toulouse', BinImporter::formatAddress([
            'numero_voie' => '0012', 'voie' => 'CHE DE LA FLAMBÈRE', 'code_postal' => 31300, 'commune' => 'Toulouse',
        ]));
        $this->assertSame('Allée Paul Gauguin, 31130 Balma', BinImporter::formatAddress([
            'numero_voie' => 'NNNN', 'voie' => 'ALL PAUL GAUGUIN', 'code_postal' => 31130, 'commune' => 'Balma',
        ]));
        $this->assertSame('Adresse inconnue', BinImporter::formatAddress([]));
    }

    public function testBundledSnapshotIsImportable(): void
    {
        $result = $this->importer()->import(BinImporter::BUNDLED_SNAPSHOT);

        $this->assertGreaterThan(1500, $result->created);
    }

    private function importer(?MockHttpClient $http = null): BinImporter
    {
        if (null === $http) {
            return self::getContainer()->get(BinImporter::class);
        }

        return new BinImporter(
            $this->em,
            self::getContainer()->get(BinRepository::class),
            $http,
            'https://example.test/unused',
            self::getContainer()->getParameter('kernel.project_dir'),
        );
    }

    /**
     * @return array<string, Bin>
     */
    private function binsByName(): array
    {
        $this->em->clear();
        $bins = [];
        foreach ($this->em->getRepository(Bin::class)->findAll() as $bin) {
            $bins[$bin->getName()] = $bin;
        }
        ksort($bins);

        return $bins;
    }
}
