<?php

namespace App\Tests\Entity;

use App\Entity\Produit;
use PHPUnit\Framework\TestCase;

final class ProduitEntityTest extends TestCase
{
    public function testStockReductionAndRestockUpdateAvailability(): void
    {
        $product = (new Produit())->setQuantiteProduit(3);

        self::assertTrue($product->isAvailable());
        $product->reduceStock(3);
        self::assertSame(0, $product->getQuantiteProduit());
        self::assertTrue($product->isOutOfStock());
        self::assertFalse($product->isAvailable());

        $product->restock(4);
        self::assertSame(4, $product->getQuantiteProduit());
        self::assertTrue($product->isAvailable());
    }

    public function testStockOperationsRejectInvalidQuantities(): void
    {
        $product = (new Produit())->setQuantiteProduit(2);

        try {
            $product->reduceStock(3);
            self::fail('Reducing stock below zero must be rejected.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('La quantité demandée dépasse la quantité disponible.', $exception->getMessage());
        }

        try {
            $product->restock(0);
            self::fail('Restocking by zero must be rejected.');
        } catch (\InvalidArgumentException $exception) {
            self::assertSame('La quantité doit être supérieure à 0.', $exception->getMessage());
        }

        self::assertSame(2, $product->getQuantiteProduit());
    }
}
