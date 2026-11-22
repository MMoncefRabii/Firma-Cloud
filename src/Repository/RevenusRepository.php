<?php

namespace App\Repository;

use App\Entity\Revenus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Revenus>
 */
class RevenusRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Revenus::class);
    }

    //    /**
    //     * @return Revenus[] Returns an array of Revenus objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('r.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Revenus
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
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
    return $this->createQueryBuilder('r')
        ->join('r.idProduction', 'p')
        ->join('p.ressource', 'res')
        ->where('res.idUser = :user')
        ->setParameter('user', $user)
        ->getQuery()
        ->getResult();
}
    

}
