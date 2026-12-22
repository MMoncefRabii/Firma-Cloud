<?php

namespace App\Command;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Psr\Log\LoggerInterface;

#[AsCommand(name: 'app:test-mailer')]
class TestMailerCommand extends Command
{
    public function __construct(
        private MailerInterface $mailer,
        private readonly LoggerInterface $logger,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Sending test email...');
        
        $email = (new Email())
            ->from('test@example.com')
            ->to('recipient@example.com')
            ->subject('Test email from Symfony')
            ->text('This is a test email')
            ->html('<p>This is a test email</p>');
            
        try {
            $this->mailer->send($email);
            $output->writeln('Email sent successfully!');
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $this->logger->error('Test email could not be queued.', ['exception_class' => $e::class]);
            $output->writeln('<error>Test email could not be queued.</error>');
            return Command::FAILURE;
        }
    }
}