<?php

namespace App\Tests\Entity;

use App\Entity\Depenses;
use App\Entity\Operation;
use PHPUnit\Framework\TestCase;

final class DepensesEntityTest extends TestCase
{
    public function testSettingOperationSynchronizesExpenseAndOperation(): void
    {
        $expense = new Depenses();
        $operation = new Operation();

        $expense->setOperation($operation);

        self::assertSame($operation, $expense->getOperation());
        self::assertSame($expense, $operation->getIdDepense());
    }
}
