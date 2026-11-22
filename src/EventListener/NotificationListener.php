<?php 
namespace App\EventListener;

use App\Repository\NotificationRepository;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Security;
use Twig\Environment;

class NotificationListener implements EventSubscriberInterface
{
    private $security;
    private $notificationRepository;
    private $twig;

    public function __construct(Security $security, NotificationRepository $notificationRepository, Environment $twig)
    {
        $this->security = $security;
        $this->notificationRepository = $notificationRepository;
        $this->twig = $twig;
    }

    public function onKernelController(ControllerEvent $event)
    {
        $user = $this->security->getUser();
        if ($user) {
            // Fetch notifications for the logged-in user
            $notifications = $this->notificationRepository->findBy(['user' => $user], ['createdAt' => 'DESC']);
            // Add notifications globally to Twig
            $this->twig->addGlobal('notifications', $notifications);
        }
    }

    public static function getSubscribedEvents(): array
    {
        // Listen to the controller event to add notifications to Twig before rendering any template
        return [
            KernelEvents::CONTROLLER => 'onKernelController',
        ];
    }
}
