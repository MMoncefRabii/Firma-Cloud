<?php

namespace App\Service;

use App\Entity\Project;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;

use App\Entity\Enum\State;

class ProjectService
{
    private $taskRepository;
    private $entityManager;

    public function __construct(TaskRepository $taskRepository, EntityManagerInterface $entityManager)
    {
        $this->taskRepository = $taskRepository;
        $this->entityManager = $entityManager;
    }

    public function checkAndUpdateProjectState(Project $project): void
    {
        $tasks = $project->getTasks();

        $allCompleted = true;

        foreach ($tasks as $task) 
        {
            if ($task->getState() !== State::COMPLETE) 
            {
                $project->setState(State::PROGRESS);
                $allCompleted = false;
                break;
            }
        }

        // If all tasks are completed, set project state to 'finished'
        if ($allCompleted) {
            $project->setState(State::COMPLETE);
            $this->entityManager->flush();
        }
    }

    public function calculateCompletionPercentage(Project $project): float
    {
        $tasks = $project->getTasks();

        if ($tasks->isEmpty()) {
            return 0.0; 
        }

        $totalTasks     = count($tasks);
        $completedTasks = 0;

        foreach ($tasks as $task) 
        {
            if ($task->getState() === State::COMPLETE) {
                $completedTasks++;
            }
        }

        return ($completedTasks / $totalTasks) * 100;
    }
}
