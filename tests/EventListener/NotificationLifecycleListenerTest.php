<?php

namespace App\Tests\EventListener;

use App\Entity\Notification;
use App\Entity\CartItem;
use App\Entity\Produit;
use App\Entity\User;
use App\EventListener\NotificationLifecycleListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\UnitOfWork;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

final class NotificationLifecycleListenerTest extends TestCase
{
    public function testCreateUpdateAndDeleteOperationsNotifyTheActingUser(): void
    {
        $createdEntity = new \stdClass();
        $updatedEntity = new \stdClass();
        $deletedEntity = new \stdClass();

        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([$createdEntity]);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([$updatedEntity]);
        $unitOfWork->method('getScheduledEntityDeletions')->willReturn([$deletedEntity]);

        $metadata = $this->createMock(ClassMetadata::class);
        $notifications = [];
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->method('getClassMetadata')->with(Notification::class)->willReturn($metadata);
        $entityManager->expects(self::exactly(3))
            ->method('persist')
            ->willReturnCallback(static function (Notification $notification) use (&$notifications): void {
                $notifications[] = $notification;
            });
        $unitOfWork->expects(self::exactly(3))
            ->method('computeChangeSet')
            ->with($metadata, self::isInstanceOf(Notification::class));

        $actor = new User();
        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($actor);

        (new NotificationLifecycleListener($security))->onFlush(new OnFlushEventArgs($entityManager));

        self::assertCount(3, $notifications);
        self::assertSame(
            [
                Notification::EVENT_RECORD_CREATED,
                Notification::EVENT_RECORD_UPDATED,
                Notification::EVENT_RECORD_DELETED,
            ],
            array_map(static fn (Notification $notification): string => $notification->getEventType(), $notifications)
        );
        foreach ($notifications as $notification) {
            self::assertSame($actor, $notification->getUser());
            self::assertSame(Notification::SEVERITY_LOW, $notification->getSeverity());
        }
    }

    public function testSystemOperationsWithoutAnAuthenticatedUserDoNotCreateActorNotices(): void
    {
        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([new \stdClass()]);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->expects(self::never())->method('persist');

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn(null);

        (new NotificationLifecycleListener($security))->onFlush(new OnFlushEventArgs($entityManager));
    }

    public function testZeroStockCreatesCriticalNoticeForTheProductSeller(): void
    {
        $seller = new User();
        $product = (new Produit())
            ->setNomProduit('Tomato')
            ->setQuantiteProduit(0)
            ->setIdVendeur($seller);

        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([$product]);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([]);
        $unitOfWork->method('getScheduledEntityDeletions')->willReturn([]);

        $metadata = [
            Notification::class => $this->createMock(ClassMetadata::class),
            Produit::class => $this->createMock(ClassMetadata::class),
        ];
        $notifications = [];
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->method('getClassMetadata')
            ->willReturnCallback(static fn (string $class): ClassMetadata => $metadata[$class]);
        $entityManager->expects(self::exactly(2))
            ->method('persist')
            ->willReturnCallback(static function (Notification $notification) use (&$notifications): void {
                $notifications[] = $notification;
            });

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($seller);
        (new NotificationLifecycleListener($security))->onFlush(new OnFlushEventArgs($entityManager));

        $stockNotice = array_values(array_filter(
            $notifications,
            static fn (Notification $notification): bool =>
                $notification->getEventType() === Notification::EVENT_STOCK_EXHAUSTED
        ));
        self::assertCount(1, $stockNotice);
        self::assertSame($seller, $stockNotice[0]->getUser());
        self::assertSame(Notification::SEVERITY_CRITICAL, $stockNotice[0]->getSeverity());
        self::assertTrue($product->isStockZeroNotified());
    }

    public function testCartHolderGetsMediumNoticeWhenStockReachesTheirCartQuantity(): void
    {
        $seller = new User();
        $cartHolder = new User();
        $product = (new Produit())
            ->setNomProduit('Tomato')
            ->setQuantiteProduit(2)
            ->setIdVendeur($seller);
        $cartItem = (new CartItem())
            ->setUser($cartHolder)
            ->setProduct($product)
            ->setQuantity(3);

        $unitOfWork = $this->createMock(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([$product, $cartItem]);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([]);
        $unitOfWork->method('getScheduledEntityDeletions')->willReturn([]);

        $metadata = [
            Notification::class => $this->createMock(ClassMetadata::class),
            CartItem::class => $this->createMock(ClassMetadata::class),
        ];
        $notifications = [];
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->method('getClassMetadata')
            ->willReturnCallback(static fn (string $class): ClassMetadata => $metadata[$class]);
        $entityManager->expects(self::exactly(3))
            ->method('persist')
            ->willReturnCallback(static function (Notification $notification) use (&$notifications): void {
                $notifications[] = $notification;
            });

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($cartHolder);
        (new NotificationLifecycleListener($security))->onFlush(new OnFlushEventArgs($entityManager));

        $thresholdNotices = array_values(array_filter(
            $notifications,
            static fn (Notification $notification): bool =>
                $notification->getEventType() === Notification::EVENT_STOCK_CART_THRESHOLD
        ));
        self::assertCount(1, $thresholdNotices);
        self::assertSame($cartHolder, $thresholdNotices[0]->getUser());
        self::assertSame(Notification::SEVERITY_MEDIUM, $thresholdNotices[0]->getSeverity());
        self::assertTrue($cartItem->isLowStockNotified());
    }
}
