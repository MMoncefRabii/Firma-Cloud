<?php

namespace App\Tests\Entity;

use App\Entity\Operation;
use App\Entity\Revenus;
use PHPUnit\Framework\TestCase;

final class RevenusEntityTest extends TestCase
{
    public function testSettingOperationSynchronizesRevenueAndOperation(): void
    {
        $revenue = new Revenus();
        $operation = new Operation();

        $revenue->setOperation($operation);

        self::assertSame($operation, $revenue->getOperation());
        self::assertSame($revenue, $operation->getIdRevenu());
    }
}
