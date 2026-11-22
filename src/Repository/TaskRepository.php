<?php

namespace App\Repository;

use App\Entity\Task;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Task>
 */
class TaskRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Task::class);
    }

    public function findCompletedTasksByDate()
    {
        return $this->createQueryBuilder('t')
            ->select('DATE(t.completedAt) as date, COUNT(t.id) as count')
            ->where('t.state = :complete')
            ->setParameter('completed', 'complete')
            ->groupBy('end_date')
            ->orderBy('end_date', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findByProjectId(int $project_id): array
    {
        return $this->createQueryBuilder('t')
            ->andWhere('t.project = :project_id')
            ->setParameter('project_id', $project_id)
            //->orderBy('t.startDate', 'ASC') 
            ->getQuery()
            ->getResult();
    }

    //    /**
    //     * @return Task[] Returns an array of Task objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('t.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Task
    //    {
    //        return $this->createQueryBuilder('t')
    //            ->andWhere('t.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
