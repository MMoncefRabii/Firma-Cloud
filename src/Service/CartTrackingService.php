<?php

namespace App\Service;

use App\Entity\CartItem;
use App\Entity\Produit;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class CartTrackingService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    /**
     * @param array<int|string, mixed> $cart
     */
    public function synchronize(User $user, array $cart, bool $flush = true): void
    {
        $existingItems = $this->entityManager->getRepository(CartItem::class)->findBy(['user' => $user]);
        $existingByProductId = [];
        foreach ($existingItems as $cartItem) {
            $productId = $cartItem->getProduct()?->getId();
            if ($productId !== null) {
                $existingByProductId[$productId] = $cartItem;
            }
        }

        $activeProductIds = [];
        foreach ($cart as $rawProductId => $item) {
            $productId = filter_var((string) $rawProductId, FILTER_VALIDATE_INT);
            $quantity = is_array($item)
                ? filter_var($item['quantite'] ?? null, FILTER_VALIDATE_INT)
                : false;

            if ($productId === false || $productId <= 0 || $quantity === false || $quantity <= 0) {
                throw new \UnexpectedValueException('The cart contains an invalid product or quantity.');
            }

            $product = $this->entityManager->find(Produit::class, $productId);
            if (!$product instanceof Produit) {
                continue;
            }

            $activeProductIds[$productId] = true;
            $cartItem = $existingByProductId[$productId] ?? null;
            if ($cartItem === null) {
                $cartItem = (new CartItem())
                    ->setUser($user)
                    ->setProduct($product)
                    ->setQuantity($quantity);
                $this->entityManager->persist($cartItem);
                continue;
            }

            if ($cartItem->getQuantity() !== $quantity) {
                $cartItem->setQuantity($quantity)->setLowStockNotified(false);
            }
        }

        foreach ($existingByProductId as $productId => $cartItem) {
            if (!isset($activeProductIds[$productId])) {
                $this->entityManager->remove($cartItem);
            }
        }

        if ($flush) {
            $this->entityManager->flush();
        }
    }
}
