<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Creates an admin account, or gives ROLE_ADMIN to an existing user.
 * The password is asked interactively (hidden input), never passed as an argument,
 * so it does not end up in the shell history.
 */
#[AsCommand(name: 'app:create-admin', description: 'Creates an admin user (or promotes an existing user to ROLE_ADMIN)')]
class CreateAdminCommand
{
    private const MIN_PASSWORD_LENGTH = 12;

    public function __construct(
        private UserRepository $users,
        private EntityManagerInterface $manager,
        private UserPasswordHasherInterface $hasher,
        private ValidatorInterface $validator,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        InputInterface $input,
        #[Argument(description: 'Email of the admin (used to log in)')] string $email,
        #[Option(description: 'Also set a new password for an existing user')] bool $resetPassword = false,
    ): int {
        $violations = $this->validator->validate($email, [new Assert\NotBlank(), new Assert\Email()]);
        if (\count($violations) > 0) {
            $io->error(sprintf('"%s" is not a valid email address.', $email));

            return Command::INVALID;
        }

        $user = $this->users->findOneBy(['email' => $email]);
        $isNew = null === $user;

        if ($isNew || $resetPassword) {
            if (!$input->isInteractive()) {
                $io->error('The password is asked interactively: run this command in a terminal, without --no-interaction.');

                return Command::FAILURE;
            }

            $password = $io->askQuestion((new Question('Password'))
                ->setHidden(true)
                ->setMaxAttempts(3)
                ->setValidator(static function (?string $value): string {
                    if (null === $value || mb_strlen($value) < self::MIN_PASSWORD_LENGTH) {
                        throw new \RuntimeException(sprintf('The password must be at least %d characters long.', self::MIN_PASSWORD_LENGTH));
                    }

                    return $value;
                }));
            $confirmation = $io->askQuestion((new Question('Repeat the password'))->setHidden(true));
            if ($password !== $confirmation) {
                $io->error('The passwords do not match.');

                return Command::FAILURE;
            }

            $user ??= (new User())->setEmail($email)->setIsVerified(true);
            $user->setPassword($this->hasher->hashPassword($user, $password));
        }

        // getRoles() always adds ROLE_USER; only the extra roles are stored.
        $roles = array_diff($user->getRoles(), ['ROLE_USER']);
        $roles[] = 'ROLE_ADMIN';
        $user->setRoles(array_values(array_unique($roles)));

        $this->manager->persist($user);
        $this->manager->flush();

        $io->success(sprintf('%s "%s" has ROLE_ADMIN.', $isNew ? 'Created admin' : 'User', $email));

        return Command::SUCCESS;
    }
}
