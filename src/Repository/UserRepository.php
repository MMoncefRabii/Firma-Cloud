<?php

namespace App\Repository;

use App\Entity\Enum\AccountStatus;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use DateTimeImmutable;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\PasswordUpgraderInterface;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository implements PasswordUpgraderInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Used to upgrade (rehash) the user's password automatically over time.
     */
    public function upgradePassword(PasswordAuthenticatedUserInterface $user, string $newHashedPassword): void
    {
        if (!$user instanceof User) {
            throw new UnsupportedUserException(sprintf('Instances of "%s" are not supported.', $user::class));
        }

        $user->setPassword($newHashedPassword);
        $this->getEntityManager()->persist($user);
        $this->getEntityManager()->flush();
    }

    public function addOauth(User $user, bool $flush): void
    {
        $this->getEntityManager()->persist($user);
        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
    
    public function findArchivedUser($userId, $googleId = null): ?User
    {
        return $this->createQueryBuilder('u')
            ->where('u.id = :userId OR u.googleId = :googleId')
            ->andWhere('u.accountStatus = :status')
            ->setParameter('userId', $userId)
            ->setParameter('googleId', $googleId)
            ->setParameter('status', AccountStatus::ARCHIVED)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return list<User>
     */
    public function findExpiredArchivedUsers(DateTimeImmutable $cutoff, int $limit = 100): array
    {
        return $this->createQueryBuilder('u')
            ->andWhere('u.accountStatus = :status')
            ->andWhere('u.archivedAt <= :cutoff')
            ->setParameter('status', AccountStatus::ARCHIVED)
            ->setParameter('cutoff', $cutoff)
            ->orderBy('u.archivedAt', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    public function countByOnlineStatus(bool $online): int
    {
        return (int) $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->andWhere('u.is_online = :online')
            ->andWhere('u.accountStatus != :deleted')
            ->setParameter('online', $online)
            ->setParameter('deleted', AccountStatus::DELETED)
            ->getQuery()
            ->getSingleScalarResult();
    }



    //    /**
    //     * @return User[] Returns an array of User objects
    //     */
    //    public function findByExampleField($value): array
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->orderBy('u.id', 'ASC')
    //            ->setMaxResults(10)
    //            ->getQuery()
    //            ->getResult()
    //        ;
    //    }

    //    public function findOneBySomeField($value): ?User
    //    {
    //        return $this->createQueryBuilder('u')
    //            ->andWhere('u.exampleField = :val')
    //            ->setParameter('val', $value)
    //            ->getQuery()
    //            ->getOneOrNullResult()
    //        ;
    //    }
}
