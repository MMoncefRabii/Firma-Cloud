<?php

namespace App\Tests\Entity;

use App\Entity\Employes;
use App\Entity\Infrastructures;
use App\Entity\Project;
use App\Entity\Task;
use PHPUnit\Framework\TestCase;

final class TaskAssignmentTest extends TestCase
{
    public function testTaskAndEmployeeAssociationsStaySynchronized(): void
    {
        $task = new Task();
        $firstEmployee = new Employes();
        $secondEmployee = new Employes();

        $task->addEmployee($firstEmployee)->addEmployee($secondEmployee);

        self::assertCount(2, $task->getEmployees());
        self::assertTrue($firstEmployee->getTasks()->contains($task));
        self::assertTrue($secondEmployee->getTasks()->contains($task));
        self::assertSame($firstEmployee, $task->getAssignee());

        $task->removeEmployee($firstEmployee);

        self::assertCount(1, $task->getEmployees());
        self::assertFalse($firstEmployee->getTasks()->contains($task));
        self::assertTrue($secondEmployee->getTasks()->contains($task));
    }

    public function testProjectAndInfrastructureAssociationsStaySynchronized(): void
    {
        $project = new Project();
        $infrastructure = new Infrastructures();

        $project->setInfrastructure($infrastructure);

        self::assertSame($infrastructure, $project->getInfrastructure());
        self::assertTrue($infrastructure->getProjects()->contains($project));

        $project->setInfrastructure(null);

        self::assertNull($project->getInfrastructure());
        self::assertFalse($infrastructure->getProjects()->contains($project));
    }
}
