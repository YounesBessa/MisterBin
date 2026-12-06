<?php

namespace App\Tests;

use App\Entity\Bin;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;

/**
 * Rebuilds the SQLite test schema from the entity mapping and clears the rate limiters before each test.
 */
trait DatabaseTestTrait
{
    protected static function resetDatabase(): EntityManagerInterface
    {
        /** @var EntityManagerInterface $em */
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $tool = new SchemaTool($em);
        $metadata = $em->getMetadataFactory()->getAllMetadata();
        $tool->dropSchema($metadata);
        $tool->createSchema($metadata);

        // Login throttling and the reset form limiter: every test starts with a clean slate.
        static::getContainer()->get('cache.rate_limiter')->clear();

        return $em;
    }

    protected static function createBin(EntityManagerInterface $em, string $name, string $address, float $lat, float $lon, bool $imported = true): Bin
    {
        $bin = (new Bin())->setName($name)->setAdress($address)->setLat((string) $lat)->setLon((string) $lon)->setImported($imported);
        $em->persist($bin);
        $em->flush();

        return $bin;
    }

    protected static function createUser(EntityManagerInterface $em, string $email, string $password, array $roles = ['ROLE_ADMIN']): User
    {
        $hasher = static::getContainer()->get('security.user_password_hasher');
        $user = (new User())->setEmail($email)->setRoles($roles)->setIsVerified(true);
        $user->setPassword($hasher->hashPassword($user, $password));
        $em->persist($user);
        $em->flush();

        return $user;
    }
}
