<?php

namespace App\Tests\Entity;

use App\Entity\Productions;
use App\Entity\Ressources;
use PHPUnit\Framework\TestCase;

final class RessourcesEntityTest extends TestCase
{
    public function testDisablingInventoryManagementClearsInventoryFields(): void
    {
        $resource = (new Ressources())
            ->setInventoryManaged(true)
            ->setQuantity(15.0)
            ->setUnit('kg')
            ->setCost(34.5)
            ->setAcquisitionDate(new \DateTimeImmutable('2026-01-15'));

        $resource->setInventoryManaged(false);

        self::assertNull($resource->getQuantity());
        self::assertNull($resource->getUnit());
        self::assertNull($resource->getCost());
        self::assertNull($resource->getAcquisitionDate());
    }

    public function testProductionAssociationStaysSynchronized(): void
    {
        $resource = new Ressources();
        $production = new Productions();

        $resource->addProduction($production);
        self::assertTrue($resource->getProductions()->contains($production));
        self::assertSame($resource, $production->getRessource());

        $resource->removeProduction($production);
        self::assertFalse($resource->getProductions()->contains($production));
        self::assertNull($production->getRessource());
    }
}
