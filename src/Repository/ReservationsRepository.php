<?php

namespace App\Repository;

use App\Entity\ReservationStatus;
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
        ->andWhere('r.status = :status')
        ->andWhere('r.date_debut < :dateFin')
        ->andWhere('r.date_fin > :dateDebut')
        ->setParameter('equipement', $equipement)
        ->setParameter('status', ReservationStatus::CONFIRMED)
        ->setParameter('dateDebut', $dateDebut)
        ->setParameter('dateFin', $dateFin)
        ->getQuery()
        ->getResult();
}

    /**
     * @return Reservations[]
     */
    public function findConfirmedOverlaps(Reservations $reservation): array
    {
        $queryBuilder = $this->createQueryBuilder('r')
            ->where('r.equipement = :equipement')
            ->andWhere('r.status = :status')
            ->andWhere('r.date_debut < :dateFin')
            ->andWhere('r.date_fin > :dateDebut')
            ->setParameter('equipement', $reservation->getEquipement())
            ->setParameter('status', ReservationStatus::CONFIRMED)
            ->setParameter('dateDebut', $reservation->getDateDebut())
            ->setParameter('dateFin', $reservation->getDateFin());

        if ($reservation->getId() !== null) {
            $queryBuilder->andWhere('r.id != :id')
                ->setParameter('id', $reservation->getId());
        }

        return $queryBuilder->getQuery()->getResult();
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
