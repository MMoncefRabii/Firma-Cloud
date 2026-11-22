<?php

namespace App\Repository;

use App\Entity\Reservations;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use App\Entity\Equipements;

/**
 * @extends ServiceEntityRepository<Reservations>
 */
class ReservationsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservations::class);
    }

    //    /**
    //     * @return Reservations[] Returns an array of Reservations objects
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

    //    public function findOneBySomeField($value): ?Reservations
    //    {
    //        return $this->createQueryBuilder('r')
    //            ->andWhere('r.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
    public function findReservationsByEquipmentAndDateRange(Equipements $equipement, \DateTimeInterface $dateDebut, \DateTimeInterface $dateFin)
{
    return $this->createQueryBuilder('r')
        ->where('r.equipement = :equipement')
        ->andWhere('r.date_debut < :dateFin')
        ->andWhere('r.date_fin > :dateDebut')
        ->setParameter('equipement', $equipement)
        ->setParameter('dateDebut', $dateDebut)
        ->setParameter('dateFin', $dateFin)
        ->getQuery()
        ->getResult();
}
public function findByUserAndStatus($user, $status)
{
    return $this->createQueryBuilder('r')
        ->andWhere('r.user = :user')
        ->andWhere('r.status = :status')
        ->setParameter('user', $user)
        ->setParameter('status', $status)
        ->getQuery()
        ->getResult();
}
}
