<?php

namespace App\Command;

use App\Repository\UserRepository;
use App\Service\ArchivedAccountPurger;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:users:purge-expired-archived',
    description: 'Permanently remove personal data for accounts archived for at least 90 days.'
)]
final class PurgeExpiredArchivedAccountsCommand extends Command
{
    private const BATCH_SIZE = 100;
    private const GRACE_PERIOD_DAYS = 90;

    public function __construct(
        private UserRepository $userRepository,
        private ArchivedAccountPurger $purger,
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $cutoff = new DateTimeImmutable(sprintf('-%d days', self::GRACE_PERIOD_DAYS));
        $purged = 0;
        $this->purger->cleanupPendingFiles();

        do {
            $users = $this->userRepository->findExpiredArchivedUsers($cutoff, self::BATCH_SIZE);
            foreach ($users as $user) {
                $userId = $user->getId();
                if ($userId === null) {
                    throw new \LogicException('An expired archived account has no database identifier.');
                }

                if ($this->purger->purge($userId, $cutoff)) {
                    ++$purged;
                }
            }
            $this->entityManager->clear();
        } while (count($users) === self::BATCH_SIZE);

        $io->success(sprintf('Purged personal data for %d expired account(s).', $purged));

        return Command::SUCCESS;
    }
}
