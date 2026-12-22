<?php

namespace App\Tests\Entity;

use App\Entity\Enum\AccountStatus;
use App\Entity\Project;
use App\Entity\User;
use App\Security\AccountStatusUserChecker;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;

final class UserAccountLifecycleTest extends TestCase
{
    public function testProjectsCollectionIsInitializedAndMaintainsTheOwningSide(): void
    {
        $user = new User();
        $project = new Project();

        self::assertCount(0, $user->getProjects());

        $project->setUser($user);
        $user->addProject($project);

        self::assertCount(1, $user->getProjects());
        self::assertSame($user, $project->getUser());

        $user->removeProject($project);

        self::assertCount(0, $user->getProjects());
    }

    public function testAccountStatusTracksTheArchiveGracePeriod(): void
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

    public function testTimestampsAreInitializedAndUpdated(): void
    {
        $user = new User();
        $createdAt = $user->getCreatedAt();

        self::assertInstanceOf(\DateTimeImmutable::class, $createdAt);
        self::assertSame($createdAt, $user->getUpdatedAt());

        $user->updateTimestamp();

        self::assertGreaterThan(new \DateTimeImmutable('-1 second'), $user->getUpdatedAt());
    }

    public function testOnlyActiveAccountsCanAuthenticate(): void
    {
        $checker = new AccountStatusUserChecker();
        $activeUser = new User();
        $checker->checkPreAuth($activeUser);
        $checker->checkPostAuth($activeUser);

        $blockedStatuses = [
            [AccountStatus::BANNED, 'Your account has been suspended.'],
            [AccountStatus::ARCHIVED, 'Your account is archived. Request a restoration link to recover it.'],
            [AccountStatus::DELETED, 'This account has been permanently deleted.'],
        ];

        foreach ($blockedStatuses as [$status, $expectedMessage]) {
            $user = (new User())->setAccountStatus($status);

            foreach (['checkPreAuth', 'checkPostAuth'] as $check) {
                try {
                    $checker->$check($user);
                    self::fail(sprintf('Expected %s accounts to be blocked by %s.', $status->value, $check));
                } catch (CustomUserMessageAuthenticationException $exception) {
                    self::assertSame($expectedMessage, $exception->getMessage());
                }
            }
        }
    }
}
