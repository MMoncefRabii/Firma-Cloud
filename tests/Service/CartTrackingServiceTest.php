<?php

namespace App\Tests\Service;

use App\Entity\CartItem;
use App\Entity\Produit;
use App\Entity\User;
use App\Service\CartTrackingService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;

final class CartTrackingServiceTest extends TestCase
{
    public function testSynchronizePersistsNewCartItemsAndFlushes(): void
    {
        $user = new User();
        $product = $this->productWithId(11);
        $repository = $this->createMock(EntityRepository::class);
        $repository->expects(self::once())->method('findBy')->with(['user' => $user])->willReturn([]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('getRepository')->with(CartItem::class)->willReturn($repository);
        $entityManager->expects(self::once())->method('find')->with(Produit::class, 11)->willReturn($product);
        $entityManager->expects(self::once())->method('persist')->with(self::callback(
            static fn (CartItem $item): bool => $item->getUser() === $user
                && $item->getProduct() === $product
                && $item->getQuantity() === 3,
        ));
        $entityManager->expects(self::once())->method('flush');

        (new CartTrackingService($entityManager))->synchronize($user, [11 => ['quantite' => 3]]);
    }

    public function testInvalidCartInputThrowsBeforeFlush(): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('findBy')->willReturn([]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->expects(self::never())->method('flush');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('The cart contains an invalid product or quantity.');
        (new CartTrackingService($entityManager))->synchronize(new User(), [11 => ['quantite' => 0]]);
    }

    public function testChangedExistingQuantityResetsLowStockNotificationWithoutFlushingWhenRequested(): void
    {
        $user = new User();
        $product = $this->productWithId(11);
        $item = (new CartItem())
            ->setUser($user)
            ->setProduct($product)
            ->setQuantity(1)
            ->setLowStockNotified(true);
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('findBy')->willReturn([$item]);
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->willReturn($repository);
        $entityManager->method('find')->with(Produit::class, 11)->willReturn($product);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('remove');
        $entityManager->expects(self::never())->method('flush');

        (new CartTrackingService($entityManager))->synchronize(
            $user,
            [11 => ['quantite' => 4]],
            false,
        );

        self::assertSame(4, $item->getQuantity());
        self::assertFalse($item->isLowStockNotified());
    }

    private function productWithId(int $id): Produit
    {
        $product = new Produit();
        $property = new \ReflectionProperty(Produit::class, 'id');
        $property->setValue($product, $id);

        return $product;
    }
}
