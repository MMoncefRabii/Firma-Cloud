<?php

namespace App\Repository;

use App\Entity\Productions;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

use App\Entity\User;
use App\Repository\RessourcesRepository;
use App\Entity\Ressources;
/**
 * @extends ServiceEntityRepository<Productions>
 */
class ProductionsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Productions::class);
    }

  public function findByTypeRessource(string $type, User $user): array
    {
        return $this->createQueryBuilder('p')
            ->join('p.ressource', 'r')
            ->join('r.idUser ', 'u') // Join with the User entity through Ressource
            ->where('r.typeRessource = :type')
            ->andWhere('u = :user') // Fix: Use :user instead of :id_user_id
            ->setParameter('type', $type)
            ->setParameter('user', $user)
            ->getQuery()
            ->getResult();
    }
   

    public function findByDateAfter(\DateTime $date)
    {
        return $this->createQueryBuilder('p')
            ->where('p.dateProduction >= :date')
            ->setParameter('date', $date)
            ->orderBy('p.dateProduction', 'ASC')
            ->getQuery()
            ->getResult();
    }
      /**
     * Trouve toutes les ressources appartenant à un utilisateur
     *
     * @param User $user
     * @return Ressources[]
     */
    public function findByUser(User $user)
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.idUser = :idUser')
            ->setParameter('user', $user)
            ->orderBy('r.nomRessource', 'ASC')
            ->getQuery()
            ->getResult();
    }
//    /**
//     * @return Productions[] Returns an array of Productions objects
//     */
//    public function findByExampleField($value): array
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->orderBy('p.id', 'ASC')
//            ->setMaxResults(10)
//            ->getQuery()
//            ->getResult()
//        ;
//    }

//    public function findOneBySomeField($value): ?Productions
//    {
//        return $this->createQueryBuilder('p')
//            ->andWhere('p.exampleField = :val')
//            ->setParameter('val', $value)
//            ->getQuery()
//            ->getOneOrNullResult()
//        ;
//    }


}
