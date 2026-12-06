<?php

namespace App\Tests\Functional;

use App\Entity\Bin;
use App\Entity\User;
use App\Tests\DatabaseTestTrait;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

class DemoResetCommandTest extends KernelTestCase
{
    use DatabaseTestTrait;

    public function testRefusesToRunOutsideDemoMode(): void
    {
        $kernel = self::bootKernel();
        $em = self::resetDatabase();
        self::createBin($em, 'kept', 'kept', 43.6, 1.4);

        $tester = new CommandTester((new Application($kernel))->find('app:demo:reset'));

        $this->assertSame(Command::FAILURE, $tester->execute([]));
        $this->assertSame(1, $em->getRepository(Bin::class)->count([]));
    }

    public function testWipesAndReseedsTheDemo(): void
    {
        $kernel = self::bootKernel();
        $em = self::resetDatabase();
        self::createBin($em, 'manual', 'manual', 43.6, 1.4, imported: false);
        self::createUser($em, 'someone@example.com', 'whatever-password');

        $tester = new CommandTester((new Application($kernel))->find('app:demo:reset'));
        $tester->execute(['--force' => true]);

        $tester->assertCommandIsSuccessful();
        $em->clear();
        $this->assertGreaterThan(1500, $em->getRepository(Bin::class)->count([]));
        $this->assertNull($em->getRepository(Bin::class)->findOneBy(['Name' => 'manual']));
        $users = $em->getRepository(User::class)->findAll();
        $this->assertCount(1, $users);
        $this->assertSame('demo@example.com', $users[0]->getEmail());
        $this->assertContains('ROLE_ADMIN', $users[0]->getRoles());

        // --if-empty leaves an existing demo alone.
        $tester->execute(['--force' => true, '--if-empty' => true]);
        $this->assertStringContainsString('nothing to do', $tester->getDisplay());
    }
}
