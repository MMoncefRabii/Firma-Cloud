<?php

namespace App\Tests\Twig;

use App\Entity\Notification;
use App\Entity\User;
use App\Repository\NotificationRepository;
use App\Twig\NotificationExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Bundle\SecurityBundle\Security;

final class NotificationExtensionTest extends TestCase
{
    public function testAnonymousTwigRenderingDoesNotQueryNotifications(): void
    {
        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn(null);

        $repository = $this->createMock(NotificationRepository::class);
        $repository->expects(self::never())->method('findLatestForUser');
        $repository->expects(self::never())->method('countUnreadForUser');

        self::assertSame(
            ['notifications' => [], 'unreadCount' => 0],
            (new NotificationExtension($security, $repository))->getNotificationData()
        );
    }

    public function testPageWithExistingNotificationListDoesNotQueryRepositoryAgain(): void
    {
        $user = new User();
        $notification = (new Notification())->setViewed(false);
        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($user);

        $repository = $this->createMock(NotificationRepository::class);
        $repository->expects(self::never())->method('findLatestForUser');
        $repository->expects(self::never())->method('countUnreadForUser');

        self::assertSame(
            ['notifications' => [$notification], 'unreadCount' => 1],
            (new NotificationExtension($security, $repository))->getNotificationData([$notification])
        );
    }

    public function testAuthenticatedLayoutLoadsOnlyItsLatestNotificationDataOnDemand(): void
    {
        $user = new User();
        $notification = (new Notification())->setViewed(false);
        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($user);

        $repository = $this->createMock(NotificationRepository::class);
        $repository->expects(self::once())
            ->method('findLatestForUser')
            ->with($user)
            ->willReturn([$notification]);
        $repository->expects(self::once())
            ->method('countUnreadForUser')
            ->with($user)
            ->willReturn(1);

        self::assertSame(
            ['notifications' => [$notification], 'unreadCount' => 1],
            (new NotificationExtension($security, $repository))->getNotificationData()
        );
    }
}
