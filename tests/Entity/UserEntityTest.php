<?php

namespace App\Tests\Entity;

use App\Entity\Enum\AccountStatus;
use App\Entity\Project;
use App\Entity\User;
use PHPUnit\Framework\TestCase;

final class UserEntityTest extends TestCase
{
    public function testArchiveStatusSetsAndClearsArchiveTimestamp(): void
    {
        $user = new User();

        self::assertSame(AccountStatus::ACTIVE, $user->getAccountStatus());
        self::assertNull($user->getArchivedAt());

        $user->setAccountStatus(AccountStatus::ARCHIVED);
        $archivedAt = $user->getArchivedAt();
        self::assertInstanceOf(\DateTimeImmutable::class, $archivedAt);

        $user->setAccountStatus(AccountStatus::ARCHIVED);
        self::assertSame($archivedAt, $user->getArchivedAt());

        $user->setAccountStatus(AccountStatus::ACTIVE);
        self::assertNull($user->getArchivedAt());
    }

    public function testRoleChangesPreserveTheDefaultUserRoleAndAvoidDuplicates(): void
    {
        $user = new User();

        $user->addRole('ROLE_ADMIN');
        $user->addRole('ROLE_ADMIN');
        self::assertEqualsCanonicalizing(['ROLE_ADMIN', 'ROLE_USER'], $user->getRoles());

        $user->removeRole('ROLE_ADMIN');
        self::assertSame(['ROLE_USER'], $user->getRoles());
    }

    public function testProjectAssociationKeepsTheOwningSideInSync(): void
    {
        $user = new User();
        $project = new Project();

        $user->addProject($project);

        self::assertTrue($user->getProjects()->contains($project));
        self::assertSame($user, $project->getUser());
    }
}
