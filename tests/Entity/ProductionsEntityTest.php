<?php

namespace App\Tests\Entity;

use App\Entity\Depenses;
use App\Entity\Productions;
use App\Entity\Revenus;
use PHPUnit\Framework\TestCase;

final class ProductionsEntityTest extends TestCase
{
    public function testLifecycleCallbacksMaintainProductionTimestamps(): void
    {
        $production = new Productions();

        $production->initializeTimestamps();
        $createdAt = $production->getCreatedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);
        self::assertSame($createdAt, $production->getUpdatedAt());

        usleep(1000);
        $production->updateTimestamp();
        self::assertGreaterThan($createdAt, $production->getUpdatedAt());
    }

    public function testRevenueAndExpenseAssociationsStaySynchronized(): void
    {
        $production = new Productions();
        $revenue = new Revenus();
        $expense = new Depenses();

        $production->addIdRevenu($revenue);
        $production->addIdDepense($expense);
        self::assertSame($production, $revenue->getIdProduction());
        self::assertSame($production, $expense->getIdProduction());

        $production->removeIdRevenu($revenue);
        $production->removeIdDepense($expense);
        self::assertNull($revenue->getIdProduction());
        self::assertNull($expense->getIdProduction());
    }
}
