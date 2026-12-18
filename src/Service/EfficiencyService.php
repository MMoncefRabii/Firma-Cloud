<?php

namespace App\Service;

use App\Entity\Enum\State;
use App\Entity\Task;
use Doctrine\ORM\EntityManagerInterface;

class EfficiencyService
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }


    public function calculateEfficiency(int $employeeId): array
    {

        $tasks = $this->entityManager->getRepository(Task::class)
            ->createQueryBuilder('task')
            ->innerJoin('task.employees', 'employee')
            ->andWhere('employee.id = :employeeId')
            ->setParameter('employeeId', $employeeId)
            ->getQuery()
            ->getResult();


        $pending    = 0;
        $inProgress = 0;
        $complete   = 0;

        foreach ($tasks as $task) 
        {
            switch ($task->getState()) 
            {
                case State::PENDING:
                    $pending++;
                    break;

                case State::PROGRESS:
                    $inProgress++;
                    break;

                case State::COMPLETE:
                    $complete++;
                    break;
            }
        }

        return [
            'pending'    => $pending,
            'inProgress' => $inProgress,
            'complete'   => $complete,
        ];
    }
}
