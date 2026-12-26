<?php

namespace App\Tests\Entity;

use App\Entity\Employes;
use App\Entity\Task;
use PHPUnit\Framework\TestCase;

final class TaskEntityTest extends TestCase
{
    public function testEmployeeAssignmentIsBidirectionalAndIdempotent(): void
    {
        $task = new Task();
        $employee = new Employes();

        $task->addEmployee($employee)->addEmployee($employee);

        self::assertCount(1, $task->getEmployees());
        self::assertTrue($employee->getTasks()->contains($task));
        self::assertSame($employee, $task->getAssignee());

        $task->removeEmployee($employee);

        self::assertCount(0, $task->getEmployees());
        self::assertFalse($employee->getTasks()->contains($task));
        self::assertNull($task->getAssignee());
    }

    public function testChangingSingleAssigneeRemovesThePreviousEmployee(): void
    {
        $task = new Task();
        $firstEmployee = new Employes();
        $nextEmployee = new Employes();

        $task->setAssignee($firstEmployee);
        $task->setAssignee($nextEmployee);

        self::assertSame($nextEmployee, $task->getAssignee());
        self::assertFalse($firstEmployee->getTasks()->contains($task));
        self::assertTrue($nextEmployee->getTasks()->contains($task));
    }
}
