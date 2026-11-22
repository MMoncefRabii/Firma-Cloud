<?php
namespace App\Command;

# symfony server --no-tls 
use App\Service\AuthService;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class TestAuthCommand extends Command
{
    protected static $defaultName = 'app:test-auth';
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        parent::__construct();
        $this->authService = $authService;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        try {
            $data = $this->authService->fetchData();
            $output->writeln("Respuesta: " . $data);
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln("Error: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}