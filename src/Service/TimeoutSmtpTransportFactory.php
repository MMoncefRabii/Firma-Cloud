<?php

namespace App\Service;

use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\SocketStream;
use Symfony\Component\Mailer\Transport\TransportFactoryInterface;
use Symfony\Component\Mailer\Transport\TransportInterface;

final class TimeoutSmtpTransportFactory implements TransportFactoryInterface
{
    public function __construct(
        private readonly TransportFactoryInterface $smtpFactory,
        private readonly TransportFactoryInterface $gmailFactory,
    ) {
    }

    public function create(Dsn $dsn): TransportInterface
    {
        $isGmail = in_array($dsn->getScheme(), ['gmail', 'gmail+smtp', 'gmail+smtps'], true);
        $transport = ($isGmail ? $this->gmailFactory : $this->smtpFactory)->create($dsn);

        if (!$transport instanceof SmtpTransport || !$transport->getStream() instanceof SocketStream) {
            throw new \LogicException('The configured SMTP transport does not support a socket timeout.');
        }

        $timeout = filter_var($dsn->getOption('timeout', 10), FILTER_VALIDATE_INT);
        if ($timeout === false || $timeout < 1 || $timeout > 60) {
            throw new \InvalidArgumentException('SMTP timeout in MAILER_DSN must be between 1 and 60 seconds.');
        }

        $transport->getStream()->setTimeout((float) $timeout);

        return $transport;
    }

    public function supports(Dsn $dsn): bool
    {
        return in_array($dsn->getScheme(), ['smtp', 'smtps', 'gmail', 'gmail+smtp', 'gmail+smtps'], true);
    }
}
