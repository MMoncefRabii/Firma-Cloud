<?php

namespace App\Repository;

use App\Entity\Maintenances;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Maintenances>
 */
class MaintenancesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Maintenances::class);
    }

    //    /**
    //     * @return Maintenances[] Returns an array of Maintenances objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('m.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Maintenances
    //    {
    //        return $this->createQueryBuilder('m')
    //            ->andWhere('m.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    public function getCountByType(): array
{
    return $this->createQueryBuilder('m')
        ->select('m.typeMaintenance, COUNT(m.id) as count')
        ->groupBy('m.typeMaintenance')
        ->getQuery()
        ->getResult();
}

public function getCountByEtat(): array
{
    return $this->createQueryBuilder('m')
        ->select('m.etatMaintenance, COUNT(m.id) as count')
        ->groupBy('m.etatMaintenance')
        ->getQuery()
        ->getResult();
}

public function getAverageCost(): float
{
    return (float) $this->createQueryBuilder('m')
        ->select('AVG(m.coutMaintenance) as avgCost')
        ->getQuery()
        ->getSingleScalarResult();
}

}
