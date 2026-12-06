<?php

namespace App\Tests\Functional;

use App\Tests\DatabaseTestTrait;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ApiTest extends WebTestCase
{
    use DatabaseTestTrait;

    public function testGetAllBinReturnsTheHistoricalPayload(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createBin($em, 'abc', '7 Rue Thérèse Avondo, 31200 Toulouse', 43.647547, 1.450788);

        $client->request('GET', '/getAllBin');

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Content-Type', 'application/json');
        $data = json_decode($client->getResponse()->getContent(), true);
        $this->assertSame([[
            'id' => 1,
            'Name' => 'abc',
            'adress' => '7 Rue Thérèse Avondo, 31200 Toulouse',
            'lat' => '43.647547',
            'lon' => '1.450788',
        ]], $data);
    }

    public function testGetAllBinAllowsTheFrontOrigin(): void
    {
        $client = static::createClient();
        self::resetDatabase();

        $client->request('GET', '/getAllBin', server: ['HTTP_ORIGIN' => 'http://localhost:3000']);

        $this->assertResponseIsSuccessful();
        $this->assertResponseHeaderSame('Access-Control-Allow-Origin', 'http://localhost:3000');
        $this->assertSame('[]', $client->getResponse()->getContent());
    }

    public function testOtherOriginsGetNoCorsHeader(): void
    {
        $client = static::createClient();
        self::resetDatabase();

        $client->request('GET', '/getAllBin', server: ['HTTP_ORIGIN' => 'https://evil.example']);

        $this->assertFalse($client->getResponse()->headers->has('Access-Control-Allow-Origin'));
    }
}
