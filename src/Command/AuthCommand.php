<?php
namespace App\Command;

use App\Service\AuthService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:test-auth', description: 'Test authentication service')]
class AuthCommand extends Command
{
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        parent::__construct();
        $this->authService = $authService;
    }

    protected function execute(InputInterface $_input, OutputInterface $output): int
    {
        unset($_input);
        try {
            $this->authService->fetchData();
            $output->writeln('OAuth provider request completed.');
            return Command::SUCCESS;
        } catch (\Throwable) {
            $output->writeln('<error>OAuth provider request failed.</error>');
            return Command::FAILURE;
        }
    }
}