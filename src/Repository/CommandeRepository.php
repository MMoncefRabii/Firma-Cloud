<?php

namespace App\Repository;

use App\Entity\Commande;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Commande>
 */
class CommandeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Commande::class);
    }

    //    /**
    //     * @return Commande[] Returns an array of Commande objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('c.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?Commande
    //    {
    //        return $this->createQueryBuilder('c')
    //            ->andWhere('c.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }

    public function getSalesStatistics(string $period): array
    {
        $queryBuilder = $this->createQueryBuilder('c')
            ->select(
                'YEAR(c.dateCommande) as year, ' .
                'MONTH(c.dateCommande) as month, ' .
                'DAY(c.dateCommande) as day, ' .
                'SUM(cp.quantiteCommandeProduit * p.prixUnitaire) as total'
            )
            ->join('c.commandeProduits', 'cp')
            ->join('cp.idProduit', 'p')
            ->groupBy('year, month, day')
            ->orderBy('year, month, day');

        switch ($period) {
            case 'day':
                $queryBuilder->where('c.dateCommande >= :startDate')
                    ->setParameter('startDate', new \DateTime('-1 day'));
                break;
            case 'week':
                $queryBuilder->where('c.dateCommande >= :startDate')
                    ->setParameter('startDate', new \DateTime('-1 week'));
                break;
            case 'month':
                $queryBuilder->where('c.dateCommande >= :startDate')
                    ->setParameter('startDate', new \DateTime('-1 month'));
                break;
        }

        return $queryBuilder->getQuery()->getResult();
    }

    public function getRevenueByCategory(): array
{
    return $this->createQueryBuilder('c')
        ->select('p.categorieCommande as category, SUM(cp.quantiteCommandeProduit * p.prixUnitaire) as total')
        ->join('c.commandeProduits', 'cp')
        ->join('cp.idProduit', 'p')
        ->groupBy('p.categorieCommande') // Grouper par la propriété categorieCommande
        ->getQuery()
        ->getResult();
}

    public function getConversionRate(): array
    {
        // Exemple simplifié : remplacez par votre logique métier
        return [
            ['label' => 'Janvier', 'rate' => 2.5],
            ['label' => 'Février', 'rate' => 3.0],
            ['label' => 'Mars', 'rate' => 3.5],
        ];
    }

    public function findAllWithUser(): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.idAcheteur', 'u') // Jointure avec l'entité User (idAcheteur)
            ->addSelect('u') // Sélectionne également les données de l'utilisateur
            ->getQuery()
            ->getResult();
    }
}
