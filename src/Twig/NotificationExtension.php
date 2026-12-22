<?php

namespace App\Twig;

use App\Entity\User;
use App\Entity\Notification;
use App\Repository\NotificationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class NotificationExtension extends AbstractExtension
{
    public function __construct(
        private readonly Security $security,
        private readonly NotificationRepository $notificationRepository
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('notification_data', [$this, 'getNotificationData']),
        ];
    }

    /**
     * @param Notification[]|null $knownNotifications
     *
     * @return array{notifications: Notification[], unreadCount: int}
     */
    public function getNotificationData(?array $knownNotifications = null): array
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            return ['notifications' => [], 'unreadCount' => 0];
        }

        if ($knownNotifications !== null) {
            return [
                'notifications' => array_slice($knownNotifications, 0, 5),
                'unreadCount' => count(array_filter(
                    $knownNotifications,
                    static fn (Notification $notification): bool => !$notification->isViewed()
                )),
            ];
        }

        return [
            'notifications' => $this->notificationRepository->findLatestForUser($user),
            'unreadCount' => $this->notificationRepository->countUnreadForUser($user),
        ];
    }
}
