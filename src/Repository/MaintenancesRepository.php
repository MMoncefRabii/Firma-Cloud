<?php

namespace App\Repository;

use App\Entity\Maintenances;
use App\Entity\User;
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
    public function countForOwner(?User $owner = null): int
    {
        $queryBuilder = $this->createQueryBuilder('m')
            ->select('COUNT(m.id)');

        if ($owner !== null) {
            $queryBuilder->join('m.infrastructure', 'i')
                ->andWhere('i.idUser = :owner')
                ->setParameter('owner', $owner);
        }

        return (int) $queryBuilder->getQuery()->getSingleScalarResult();
    }

    public function getCountByType(?User $owner = null): array
{
    $queryBuilder = $this->createQueryBuilder('m')
        ->select('m.typeMaintenance, COUNT(m.id) as count')
        ->groupBy('m.typeMaintenance');
    if ($owner !== null) {
        $queryBuilder->join('m.infrastructure', 'i')
            ->andWhere('i.idUser = :owner')
            ->setParameter('owner', $owner);
    }

    return $queryBuilder->getQuery()->getResult();
}

public function getCountByEtat(?User $owner = null): array
{
    $queryBuilder = $this->createQueryBuilder('m')
        ->select('m.etatMaintenance, COUNT(m.id) as count')
        ->groupBy('m.etatMaintenance');
    if ($owner !== null) {
        $queryBuilder->join('m.infrastructure', 'i')
            ->andWhere('i.idUser = :owner')
            ->setParameter('owner', $owner);
    }

    return $queryBuilder->getQuery()->getResult();
}

public function getAverageCost(?User $owner = null): float
{
    $queryBuilder = $this->createQueryBuilder('m')
        ->select('COALESCE(AVG(m.coutMaintenance), 0) as avgCost');
    if ($owner !== null) {
        $queryBuilder->join('m.infrastructure', 'i')
            ->andWhere('i.idUser = :owner')
            ->setParameter('owner', $owner);
    }

    return (float) $queryBuilder
        ->getQuery()
        ->getSingleScalarResult();
}

}
