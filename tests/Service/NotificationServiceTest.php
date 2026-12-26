<?php

namespace App\Tests\Service;

use App\Entity\Notification;
use App\Entity\Produit;
use App\Entity\User;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

final class NotificationServiceTest extends TestCase
{
    public function testOutOfStockProductCreatesCriticalNoticeAndSendsEmail(): void
    {
        $seller = (new User())->setEmail('seller@example.com');
        $product = (new Produit())
            ->setNomProduit('Tomato')
            ->setQuantiteProduit(0)
            ->setIdVendeur($seller);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('persist')->with(self::callback(
            static fn (Notification $notice): bool => $notice->getUser() === $seller
                && $notice->getProduct() === $product
                && $notice->getSeverity() === Notification::SEVERITY_CRITICAL
                && $notice->getEventType() === Notification::EVENT_STOCK_EXHAUSTED,
        ));
        $entityManager->expects(self::once())->method('flush');
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send')->with(self::isInstanceOf(Email::class));

        (new NotificationService($mailer, $entityManager, $this->createMock(LoggerInterface::class)))
            ->notifyVendeurStockEpuise($product);

        self::assertTrue($product->isStockZeroNotified());
    }

    public function testAlreadyNotifiedOutOfStockProductDoesNotCreateDuplicateNotice(): void
    {
        $seller = (new User())->setEmail('seller@example.com');
        $product = (new Produit())
            ->setNomProduit('Tomato')
            ->setQuantiteProduit(0)
            ->setIdVendeur($seller)
            ->setStockZeroNotified(true);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->expects(self::once())->method('send');

        (new NotificationService($mailer, $entityManager, $this->createMock(LoggerInterface::class)))
            ->notifyVendeurStockEpuise($product);
    }

    public function testMailerFailureIsLoggedAndPropagated(): void
    {
        $seller = (new User())->setEmail('seller@example.com');
        $product = (new Produit())
            ->setNomProduit('Tomato')
            ->setQuantiteProduit(0)
            ->setIdVendeur($seller);
        $mailerException = new \RuntimeException('Mailer unavailable');
        $mailer = $this->createMock(MailerInterface::class);
        $mailer->method('send')->willThrowException($mailerException);
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error')->with(
            'Product stock notification could not be queued.',
            self::arrayHasKey('exception_class'),
        );

        try {
            (new NotificationService(
                $mailer,
                $this->createMock(EntityManagerInterface::class),
                $logger,
            ))->notifyVendeurStockEpuise($product);
            self::fail('Mailer failures should be propagated.');
        } catch (\RuntimeException $exception) {
            self::assertSame($mailerException, $exception);
        }
    }
}
