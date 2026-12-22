<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Notification;
use App\Repository\NotificationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;

#[Route('/notifications')]
#[IsGranted('ROLE_USER')]
class NotificationsController extends AbstractController
{
    #[Route('/', name: 'app_notifications_index', methods: ['GET'])]
    public function index(Security $security, NotificationRepository $notificationRepository): Response
    {
        $user = $security->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Vous devez être connecté pour voir vos notifications.');
        }

        $notifications = $notificationRepository->findBy(['user' => $user], ['createdAt' => 'DESC']);

        return $this->render('notifications/index.html.twig', [
            'notifications' => $notifications,
            'currentUser' => $user,
        ]);
    }

    #[Route('/mark-as-read/{id}', name: 'app_notifications_mark_as_read', methods: ['POST'])]
    public function markAsRead(Request $request, Notification $notification, EntityManagerInterface $entityManager, Security $security): JsonResponse
    {
        $this->denyAccessUnlessGranted('OWNER', $notification);

        if (!$this->isCsrfTokenValid('notification_mark_as_read'.$notification->getId(), $request->getPayload()->getString('_token'))) {
            return new JsonResponse(['success' => false, 'error' => 'Invalid CSRF token.'], Response::HTTP_FORBIDDEN);
        }

        $notification->setViewed(true);
        $entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    #[Route('/delete/{id}', name: 'app_notifications_delete', methods: ['POST'])]
    public function delete(Request $request, Notification $notification, EntityManagerInterface $entityManager, Security $security): JsonResponse
    {
        $this->denyAccessUnlessGranted('OWNER', $notification);

        if (!$this->isCsrfTokenValid('notification_delete'.$notification->getId(), $request->getPayload()->getString('_token'))) {
            return new JsonResponse(['success' => false, 'error' => 'Invalid CSRF token.'], Response::HTTP_FORBIDDEN);
        }

        $entityManager->remove($notification);
        $entityManager->flush();

        return new JsonResponse(['success' => true]);
    }

    // This is where you add the getNotifications method
    #[Route('/get', name: 'app_notifications_get', methods: ['GET'])]
    public function getNotifications(Security $security, NotificationRepository $notificationRepository): JsonResponse
    {
        $user = $security->getUser();
        if (!$user) {
            return new JsonResponse(['error' => 'User not logged in'], Response::HTTP_UNAUTHORIZED);
        }

        $notifications = $notificationRepository->findBy(['user' => $user, 'viewed' => false], ['createdAt' => 'DESC']);
        
        // Return notifications as JSON
        return new JsonResponse([
            'notifications' => array_map(fn($notif) => $notif->getMessage(), $notifications),
        ]);
    }
}
