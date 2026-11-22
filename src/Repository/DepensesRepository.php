<?php

namespace App\Repository;

use App\Entity\Depenses;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Depenses>
 */
class DepensesRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Depenses::class);
    }

    //    /**
    //     * @return Depenses[] Returns an array of Depenses objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('d.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Depenses
    //    {
    //        return $this->createQueryBuilder('d')
    //            ->andWhere('d.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    public function findByMonth($month)
    {
        return $this->createQueryBuilder('r')
            ->select('r')
            ->where('MONTH(r.date) = :month')
            ->setParameter('month', $month)
            ->getQuery()
            ->getResult();
    }
    public function findByUser($user)
{
    return $this->createQueryBuilder('d')
        ->join('d.idProduction', 'p')
        ->join('p.ressource', 'r')
        ->where('r.idUser = :user')
        ->setParameter('user', $user)
        ->getQuery()
        ->getResult();
}
    

}
