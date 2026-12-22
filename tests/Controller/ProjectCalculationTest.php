<?php

namespace App\Tests\Controller;

use App\Controller\ProjectController;
use App\Entity\Project;
use App\Repository\TaskRepository;
use App\Service\ProjectService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

final class ProjectCalculationTest extends TestCase
{
    public function testCompletedProjectsWithoutEndDatesAreOmittedFromCharts(): void
    {
        $project = new Project();
        $entityManager = $this->entityManagerReturning([$project]);
        $controller = $this->projectController();

        $completed = $controller->getProjectsCompleted($entityManager);
        $completion = $controller->getProjectCompletion(
            $entityManager,
            new ProjectService($this->createMock(TaskRepository::class), $entityManager)
        );

        self::assertSame([], json_decode($completed->getContent(), true));
        self::assertSame([], json_decode($completion->getContent(), true));
    }

    public function testProjectProgressWithNoTasksReturnsAnEmptySeries(): void
    {
        $taskRepository = $this->createMock(TaskRepository::class);
        $taskRepository->expects(self::once())
            ->method('findBy')
            ->willReturn([]);

        $response = $this->projectController()->projectProgress(new Project(), $taskRepository);

        self::assertInstanceOf(JsonResponse::class, $response);
        self::assertSame([], json_decode($response->getContent(), true));
    }

    /**
     * @param Project[] $projects
     */
    private function entityManagerReturning(array $projects): EntityManagerInterface
    {
        $repository = $this->getMockBuilder(EntityRepository::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['findBy'])
            ->getMock();
        $repository->method('findBy')->willReturn($projects);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->with(Project::class)->willReturn($repository);

        return $entityManager;
    }

    private function projectController(): ProjectController
    {
        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->method('isGranted')->willReturn(true);

        $container = new ContainerBuilder();
        $container->set('security.authorization_checker', $authorizationChecker);

        $controller = new ProjectController();
        $controller->setContainer($container);

        return $controller;
    }
}
