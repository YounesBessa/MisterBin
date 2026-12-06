<?php

namespace App\Tests\Functional;

use App\Entity\User;
use App\Tests\DatabaseTestTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PasswordResetTest extends WebTestCase
{
    use DatabaseTestTrait;

    private const NEW_PASSWORD = 'a-brand-new-password';

    private ?string $demoBackup = null;

    protected function setUp(): void
    {
        $this->demoBackup = $_SERVER['APP_DEMO'] ?? null;
    }

    protected function tearDown(): void
    {
        $_SERVER['APP_DEMO'] = $_ENV['APP_DEMO'] = $this->demoBackup ?? '0';
        parent::tearDown();
    }

    public function testAdminResetsThePasswordWithTheEmailedLink(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', 'the-old-password');

        $this->requestReset($client, 'admin@example.com');

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertEmailAddressContains($email, 'To', 'admin@example.com');
        $this->assertResponseRedirects('/login');
        preg_match('#http://localhost(/reset-password/[0-9a-f]{64})#', $email->getTextBody(), $match);
        $this->assertNotEmpty($match, 'the e-mail contains the reset link');
        $link = $match[1];

        $user = $em->getRepository(User::class)->findOneBy(['email' => 'admin@example.com']);
        $this->assertNotSame(substr($link, -64), $user->getResetTokenHash(), 'only a hash of the token is stored');

        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-success', 'Si un compte admin correspond');

        // Too short, then mismatching, then valid.
        $client->request('GET', $link);
        $client->submitForm('Enregistrer', ['password' => 'short', 'password_confirmation' => 'short']);
        $this->assertResponseStatusCodeSame(422);
        $client->submitForm('Enregistrer', ['password' => self::NEW_PASSWORD, 'password_confirmation' => 'something-else-entirely']);
        $this->assertResponseStatusCodeSame(422);
        $client->submitForm('Enregistrer', ['password' => self::NEW_PASSWORD, 'password_confirmation' => self::NEW_PASSWORD]);
        $this->assertResponseRedirects('/login');

        // The new password works.
        $client->request('GET', '/login');
        $client->submitForm('Se connecter', ['email' => 'admin@example.com', 'password' => self::NEW_PASSWORD]);
        $this->assertResponseRedirects('/admin');

        // The link only works once.
        $client->request('GET', $link);
        $this->assertResponseRedirects('/reset-password');
    }

    public function testExpiredTokenIsRefused(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        $user = self::createUser($em, 'admin@example.com', 'the-old-password');
        $token = str_repeat('ab', 32);
        $user->setResetToken(hash('sha256', $token), new \DateTimeImmutable('-1 minute'));
        $em->flush();

        $client->request('GET', '/reset-password/'.$token);

        $this->assertResponseRedirects('/reset-password');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'invalide ou a expiré');
    }

    public function testUnknownEmailGetsTheSameAnswerButNoEmail(): void
    {
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'user@example.com', 'the-old-password', []); // not an admin

        $this->requestReset($client, 'nobody@example.com');
        $this->assertResponseRedirects('/login');
        $this->requestReset($client, 'user@example.com');
        $this->assertResponseRedirects('/login');

        $this->assertEmailCount(0);
    }

    public function testRequestsAreRateLimited(): void
    {
        $client = static::createClient();
        $client->disableReboot();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', 'the-old-password');

        for ($i = 0; $i < 4; ++$i) {
            $this->requestReset($client, 'admin@example.com');
        }

        $this->assertResponseRedirects('/reset-password');
        $client->followRedirect();
        $this->assertSelectorTextContains('.alert-danger', 'Trop de demandes');
    }

    public function testDemoModeSendsNoEmail(): void
    {
        $_SERVER['APP_DEMO'] = $_ENV['APP_DEMO'] = '1';
        $client = static::createClient();
        $em = self::resetDatabase();
        self::createUser($em, 'admin@example.com', 'the-old-password');

        $client->request('GET', '/reset-password');

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.alert-info', 'e-mails sont désactivés dans la démo');
        $this->assertSelectorNotExists('input[name="email"]');
        $client->request('POST', '/reset-password', ['email' => 'admin@example.com']);
        $this->assertEmailCount(0);
    }

    private function requestReset(KernelBrowser $client, string $email): void
    {
        $client->request('GET', '/reset-password');
        $client->submitForm('Envoyer le lien', ['email' => $email]);
    }
}
