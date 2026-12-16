<?php

namespace App\Command;

use App\Entity\User;
use App\Entity\Enum\AccountStatus;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Create an administrator account.',
)]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email = $io->ask('Admin email', null, static function (?string $email): string {
            $email = trim($email ?? '');
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new \RuntimeException('Enter a valid email address.');
            }

            return strtolower($email);
        });

        if ($this->entityManager->getRepository(User::class)->findOneBy(['email' => $email]) !== null) {
            $io->error('A user with that email already exists.');

            return Command::FAILURE;
        }

        $password = $io->askHidden('Admin password', static function (?string $password): string {
            if (strlen($password ?? '') < 8) {
                throw new \RuntimeException('The password must contain at least 8 characters.');
            }

            return $password;
        });

        $admin = (new User())
            ->setEmail($email)
            ->setUsername('Admin')
            ->setSurnameUser('Administrator')
            ->setRoles(['ROLE_ADMIN'])
            ->setIsVerified(true)
            ->setIsOnline(false)
            ->setAccountStatus(AccountStatus::ACTIVE);
        $admin->setPassword($this->passwordHasher->hashPassword($admin, $password));

        $this->entityManager->persist($admin);
        $this->entityManager->flush();

        $io->success(sprintf('Administrator account created for %s.', $email));

        return Command::SUCCESS;
    }
}
