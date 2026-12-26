<?php

namespace App\Tests\Entity;

use App\Entity\Collaborateur;
use App\Entity\Enum\State;
use App\Entity\Infrastructures;
use App\Entity\Project;
use App\Entity\Task;
use PHPUnit\Framework\TestCase;

final class ProjectEntityTest extends TestCase
{
    public function testLifecycleCallbacksInitializeAndRefreshTimestamps(): void
    {
        $project = new Project();
        self::assertNull($project->getCreatedAt());

        $project->initializeTimestamps();
        $createdAt = $project->getCreatedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);
        self::assertSame($createdAt, $project->getUpdatedAt());

        usleep(1000);
        $project->updateTimestamp();
        self::assertGreaterThan($createdAt, $project->getUpdatedAt());
    }

    public function testProjectAssociationsStaySynchronized(): void
    {
        $project = new Project();
        $task = new Task();
        $collaborateur = new Collaborateur();
        $infrastructure = new Infrastructures();

        $project->addTask($task);
        $project->addCollaborateur($collaborateur);
        $project->setInfrastructure($infrastructure);
        $project->setState(State::PROGRESS);

        self::assertSame($project, $task->getProject());
        self::assertTrue($collaborateur->getProjects()->contains($project));
        self::assertTrue($infrastructure->getProjects()->contains($project));
        self::assertSame(State::PROGRESS, $project->getState());

        $project->removeTask($task);
        $project->removeCollaborateur($collaborateur);
        $project->setInfrastructure(null);

        self::assertNull($task->getProject());
        self::assertFalse($collaborateur->getProjects()->contains($project));
        self::assertFalse($infrastructure->getProjects()->contains($project));
    }
}
