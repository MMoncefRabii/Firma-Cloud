<?php

namespace App\Repository;

use App\Entity\Infrastructures;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Infrastructures>
 */
class InfrastructuresRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Infrastructures::class);
    }

    //    /**
    //     * @return Infrastructures[] Returns an array of Infrastructures objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('i')
    //            ->andWhere('i.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('i.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Infrastructures
    //    {
    //        return $this->createQueryBuilder('i')
    //            ->andWhere('i.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    public function countInfrastructuresByType(): array
{
    return $this->createQueryBuilder('i')
        ->select('i.typeInfrastructure, COUNT(i.id) AS count')
        ->groupBy('i.typeInfrastructure')
        ->getQuery()
        ->getResult();
}

public function countInfrastructuresByEtat(): array
{
    return $this->createQueryBuilder('i')
        ->select('i.etatInfrastructure, COUNT(i.id) AS count')
        ->groupBy('i.etatInfrastructure')
        ->getQuery()
        ->getResult();
}
}
