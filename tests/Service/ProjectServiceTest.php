<?php

namespace App\Tests\Service;

use App\Entity\Enum\State;
use App\Entity\Project;
use App\Entity\Task;
use App\Repository\TaskRepository;
use App\Service\ProjectService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class ProjectServiceTest extends TestCase
{
    public function testCompletionPercentageHandlesEmptyAndMixedTaskLists(): void
    {
        $service = $this->createService();
        $project = new Project();

        self::assertSame(0.0, $service->calculateCompletionPercentage($project));

        $project->addTask((new Task())->setState(State::COMPLETE));
        $project->addTask((new Task())->setState(State::PROGRESS));
        $project->addTask((new Task())->setState(State::COMPLETE));

        self::assertEqualsWithDelta(200 / 3, $service->calculateCompletionPercentage($project), 0.000001);
    }

    public function testAllCompletedTasksMarkProjectCompleteAndFlush(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::once())->method('flush');
        $service = new ProjectService($this->createMock(TaskRepository::class), $entityManager);
        $project = (new Project())->addTask((new Task())->setState(State::COMPLETE));

        $service->checkAndUpdateProjectState($project);

        self::assertSame(State::COMPLETE, $project->getState());
    }

    public function testIncompleteTaskMarksProjectInProgressWithoutFlushing(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');
        $service = new ProjectService($this->createMock(TaskRepository::class), $entityManager);
        $project = (new Project())->addTask((new Task())->setState(State::PENDING));

        $service->checkAndUpdateProjectState($project);

        self::assertSame(State::PROGRESS, $project->getState());
    }

    private function createService(): ProjectService
    {
        return new ProjectService(
            $this->createMock(TaskRepository::class),
            $this->createMock(EntityManagerInterface::class),
        );
    }
}
