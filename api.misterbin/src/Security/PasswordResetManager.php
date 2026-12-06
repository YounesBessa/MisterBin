<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Password reset for admins: a random 256-bit token, valid for one hour and usable once.
 * Only its SHA-256 is stored, so a database leak does not give working reset links.
 */
class PasswordResetManager
{
    public const TOKEN_TTL = '+1 hour';
    public const MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $manager,
        private UserPasswordHasherInterface $hasher,
        private ClockInterface $clock,
    ) {
    }

    /**
     * @return array{User, string}|null the admin and the plain token to send, or null when no admin has this e-mail
     */
    public function createToken(string $email): ?array
    {
        $user = $this->users->findOneBy(['email' => mb_strtolower(trim($email))])
            ?? $this->users->findOneBy(['email' => trim($email)]);
        if (null === $user || !\in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return null;
        }

        $token = bin2hex(random_bytes(32));
        $user->setResetToken(self::hash($token), $this->clock->now()->modify(self::TOKEN_TTL));
        $this->manager->flush();

        return [$user, $token];
    }

    public function findUserByToken(string $token): ?User
    {
        if (!preg_match('/^[0-9a-f]{64}$/', $token)) {
            return null;
        }

        $user = $this->users->findOneBy(['resetTokenHash' => self::hash($token)]);
        $expiresAt = $user?->getResetTokenExpiresAt();
        if (null === $expiresAt || $expiresAt <= $this->clock->now()) {
            return null;
        }

        return $user;
    }

    public function resetPassword(User $user, string $plainPassword): void
    {
        $user->setPassword($this->hasher->hashPassword($user, $plainPassword));
        $user->setResetToken(null, null);
        $this->manager->flush();
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }
}
