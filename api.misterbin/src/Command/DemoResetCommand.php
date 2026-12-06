<?php

namespace App\Command;

use App\Entity\Bin;
use App\Entity\User;
use App\Service\BinImporter;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Wipes the database and reseeds the demo: the bundled open-data snapshot (no network needed)
 * and the demo admin. Meant to run nightly from cron on the demo server.
 */
#[AsCommand(name: 'app:demo:reset', description: 'Wipes all bins and users, then reseeds the demo data and the demo admin')]
class DemoResetCommand
{
    public function __construct(
        private EntityManagerInterface $manager,
        private BinImporter $importer,
        private UserPasswordHasherInterface $hasher,
        #[Autowire('%env(bool:APP_DEMO)%')] private bool $demo,
        #[Autowire('%env(DEMO_ADMIN_EMAIL)%')] private string $demoEmail,
        #[Autowire('%env(DEMO_ADMIN_PASSWORD)%')] private string $demoPassword,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Run even when APP_DEMO is not enabled (deletes every bin and user!)')] bool $force = false,
        #[Option(description: 'Only seed when the database has no bin yet (used by the Docker entrypoint)')] bool $ifEmpty = false,
    ): int {
        if (!$this->demo && !$force) {
            $io->error('APP_DEMO is not enabled. This command deletes every bin and user: add --force to run it anyway.');

            return Command::FAILURE;
        }

        if ($ifEmpty && $this->manager->getRepository(Bin::class)->count([]) > 0) {
            $io->note('The database already has bins: nothing to do.');

            return Command::SUCCESS;
        }

        // TRUNCATE (DELETE on SQLite) also restarts the ids at 1.
        $connection = $this->manager->getConnection();
        foreach ([Bin::class, User::class] as $entity) {
            $table = $this->manager->getClassMetadata($entity)->getTableName();
            $connection->executeStatement($connection->getDatabasePlatform()->getTruncateTableSQL($connection->quoteSingleIdentifier($table)));
        }

        $result = $this->importer->import(BinImporter::BUNDLED_SNAPSHOT);

        $admin = (new User())->setEmail($this->demoEmail)->setRoles(['ROLE_ADMIN'])->setIsVerified(true);
        $admin->setPassword($this->hasher->hashPassword($admin, $this->demoPassword));
        $this->manager->persist($admin);
        $this->manager->flush();

        $io->success(sprintf('Demo reset: %d bins imported from %s, admin %s created.', $result->created, BinImporter::BUNDLED_SNAPSHOT, $this->demoEmail));

        return Command::SUCCESS;
    }
}
