<?php

namespace App\Tests\Entity;

use App\Entity\Commande;
use App\Entity\CommandeProduit;
use PHPUnit\Framework\TestCase;

final class CommandeEntityTest extends TestCase
{
    public function testAddingAndRemovingOrderLineKeepsBothSidesSynchronized(): void
    {
        $order = new Commande();
        $orderLine = new CommandeProduit();

        $order->addCommandeProduit($orderLine);
        self::assertTrue($order->getCommandeProduits()->contains($orderLine));
        self::assertSame($order, $orderLine->getIdCommande());

        $order->removeCommandeProduit($orderLine);
        self::assertFalse($order->getCommandeProduits()->contains($orderLine));
        self::assertNull($orderLine->getIdCommande());
    }
}
