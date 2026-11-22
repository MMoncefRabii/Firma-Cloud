<?php

namespace App\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Http\Event\LogoutEvent;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Core\Security;
use App\Entity\User;

class LogoutListener implements EventSubscriberInterface
{
    private EntityManagerInterface $entityManager;
    private Security $security;

    public function __construct(EntityManagerInterface $entityManager, Security $security)
    {
        $this->entityManager = $entityManager;
        $this->security = $security;
    }

    // Este método se ejecutará cuando se dispare el evento de logout
    public function onLogout(LogoutEvent $event): void
    {
        $user = $this->security->getUser(); // Obtener el usuario desde el contexto de seguridad

        if ($user instanceof User) {
            // Cambiar el estado de isOnline a false cuando el usuario se desconecte
            $user->setIsOnline(false);
            $this->entityManager->persist($user);
            $this->entityManager->flush();
        }
    }

    // Definir a qué evento se suscribe el listener
    public static function getSubscribedEvents(): array
    {
        return [
            LogoutEvent::class => 'onLogout',
        ];
    }
}
