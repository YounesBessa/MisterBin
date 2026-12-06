<?php

namespace App\Tests\Functional;

use App\Entity\Bin;
use App\Tests\DatabaseTestTrait;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class AdminTest extends WebTestCase
{
    use DatabaseTestTrait;

    private const PASSWORD = 'correct-horse-battery';

    public function testAnonymousVisitorIsSentToTheLoginPage(): void
    {
        $client = static::createClient();
        self::resetDatabase();

        $client->request('GET', '/admin');

        $this->assertResponseRedirects('/login');
        $client->followRedirect();
        $this->assertSelectorExists('input[name="email"]');
        $this->assertSelectorExists('a[href="/reset-password"]');
    }

    public function testUserWithoutAdminRoleIsForbidden(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'user@example.com', self::PASSWORD, []);

        $this->logIn($client, 'user@example.com', self::PASSWORD);
        $client->request('GET', '/admin');

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminLogsInAndSeesTheBinList(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', self::PASSWORD);
        self::createBin($em, 'b1', '1 Place du Capitole, 31000 Toulouse', 43.6045, 1.4442);

        $this->logIn($client, 'admin@example.com', self::PASSWORD);
        $this->assertResponseRedirects('/admin');
        $client->followRedirect(); // dashboard → bin list
        $client->followRedirect();

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('body', '1 Place du Capitole');
        $this->assertSelectorExists('form[action="/updateBin"]');
    }

    public function testWrongPasswordShowsAnError(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', self::PASSWORD);

        $this->logIn($client, 'admin@example.com', 'wrong-password');

        $this->assertResponseRedirects('/login');
        $client->followRedirect();
        $this->assertSelectorExists('.alert-danger');
    }

    public function testLoginIsThrottledAfterFiveFailures(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', self::PASSWORD);

        for ($i = 0; $i < 5; ++$i) {
            $this->logIn($client, 'admin@example.com', 'wrong-password');
        }
        // Even the right password is refused now.
        $this->logIn($client, 'admin@example.com', self::PASSWORD);
        $client->followRedirect();

        $this->assertSelectorTextContains('.alert-danger', 'Trop de tentatives de connexion');
        $client->request('GET', '/admin');
        $this->assertResponseRedirects('/login');
    }

    public function testUpdateBinIsPostOnlyAndAdminOnly(): void
    {
        $client = static::createClient();
        self::resetDatabase();

        $client->request('GET', '/updateBin');
        $this->assertResponseStatusCodeSame(405);

        $client->request('POST', '/updateBin');
        $this->assertResponseRedirects('/login');
    }

    public function testUpdateBinNeedsAValidCsrfToken(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', self::PASSWORD);
        $this->logIn($client, 'admin@example.com', self::PASSWORD);

        $client->request('POST', '/updateBin', ['_token' => 'forged']);

        $this->assertResponseStatusCodeSame(403);
    }

    public function testAdminButtonSynchronisesTheBins(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', self::PASSWORD);
        self::createBin($em, 'vanished', 'gone', 43.5, 1.5);
        $this->logIn($client, 'admin@example.com', self::PASSWORD);

        // The import button of the bin list (BINS_SOURCE_URL points to a fixture in .env.test).
        $crawler = $client->request('GET', '/admin/bin');
        $client->submit($crawler->filter('form[action="/updateBin"]')->form());

        $this->assertResponseRedirects();
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', '3 ajoutée(s), 0 mise(s) à jour, 1 supprimée(s)');
        $em->clear();
        $this->assertSame(['brand-new', 'known-moved', 'known-same'], array_map(
            static fn (Bin $bin) => $bin->getName(),
            $em->getRepository(Bin::class)->findBy([], ['Name' => 'ASC']),
        ));
    }

    public function testUpdateBinAnswersJsonClients(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', self::PASSWORD);
        $this->logIn($client, 'admin@example.com', self::PASSWORD);
        $crawler = $client->request('GET', '/admin/bin');
        $token = $crawler->filter('form[action="/updateBin"] input[name="_token"]')->attr('value');

        $client->request('POST', '/updateBin', ['_token' => $token], server: ['HTTP_ACCEPT' => 'application/json']);

        $this->assertResponseIsSuccessful();
        $this->assertSame(
            ['newBin' => 3, 'updated' => 0, 'removed' => 0, 'total' => 3],
            json_decode($client->getResponse()->getContent(), true),
        );
    }

    private function logIn(KernelBrowser $client, string $email, string $password): void
    {
        $client->request('GET', '/login');
        $client->submitForm('Se connecter', ['email' => $email, 'password' => $password]);
    }
}
