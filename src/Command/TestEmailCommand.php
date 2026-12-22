<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;

#[AsCommand(
    name: 'app:test-email',
    description: 'Test sending an email.',
)]
class TestEmailCommand extends Command
{
    private $mailer;

    public function __construct(MailerInterface $mailer, private readonly LoggerInterface $logger)
    {
        $this->mailer = $mailer;

        parent::__construct();
    }

    protected function execute(InputInterface $_input, OutputInterface $output): int
    {
        unset($_input);
        $email = (new Email())
            ->from('no-reply@yourstore.com')
            ->to('vendeur@example.com')
            ->subject('Test Email')
            ->text('This is a test email.');

        try {
            $this->mailer->send($email);
        } catch (\Throwable $exception) {
            $this->logger->error('Test email could not be queued.', ['exception_class' => $exception::class]);
            $output->writeln('<error>Test email could not be queued.</error>');

            return Command::FAILURE;
        }

        $output->writeln('Test email sent.');

        return Command::SUCCESS;
    }
}