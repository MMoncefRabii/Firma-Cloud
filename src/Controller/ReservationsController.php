<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Equipements;
use App\Entity\Notification;
use App\Entity\Reservations;
use App\Entity\ReservationStatus;
use App\Entity\User;
use App\Form\ReservationsType;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\LockMode;
use App\Repository\ReservationsRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Dompdf\Dompdf;
use Dompdf\Options;
use App\Service\ExternalServiceException;
use App\Service\StripeCheckoutService;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;


#[Route('/reservations')]
#[IsGranted('ROLE_USER')]
final class ReservationsController extends AbstractController
{
    public function __construct(private readonly StripeCheckoutService $stripeCheckoutService)
    {
    }
    // doit trouver les reservation de son propre equipement implementation dans show details de ceci  selon le status de reservation 
    #[Route(name: 'app_reservations_index', methods: ['GET'])]
    public function index(ReservationsRepository $reservationsRepository, Security $security, Request $request): Response
    {
        $user = $security->getUser();
        if (!$user) {
            throw $this->createAccessDeniedException('Vous devez être connecté pour accéder à cette page.');
        }
    
        $statusValue = $request->query->get('status', ReservationStatus::CONFIRMED->value);
        $status = is_string($statusValue) ? ReservationStatus::tryFrom($statusValue) : null;
        
        // Fetch reservations based on the status (or all reservations for the user)
        if ($status === null) {
            $reservations = [];
        } else {
            $queryBuilder = $reservationsRepository->createQueryBuilder('reservation')
                ->leftJoin('reservation.equipement', 'equipment')
                ->andWhere('reservation.status = :status')
                ->setParameter('status', $status);

            if (!$this->isGranted('ROLE_ADMIN')) {
                $queryBuilder->andWhere('reservation.user = :user OR equipment.idUserP = :user')
                    ->setParameter('user', $user);
            }

            $reservations = $queryBuilder->getQuery()->getResult();
        }
    
        return $this->render('reservations/index.html.twig', [
            'reservations' => $reservations,
            'status' => $status?->value,
        ]);
    }
    #[Route('/payement/{id}',name:'app_reservations_payer',methods:"POST")]
    public function payement(Request $request, ReservationsRepository $reservationsRepository, int $id): Response
    {
        $reservation = $reservationsRepository->find($id);
    
        if (!$reservation) {
            throw $this->createNotFoundException('Réservation non trouvée.');
        }
        $this->denyAccessUnlessGranted('OWNER', $reservation);
    
        try {
            $checkoutUrl = $this->stripeCheckoutService->createCheckoutSession(
                $reservation,
                $this->generateUrl('app_reservations_success', ['id' => $id], UrlGeneratorInterface::ABSOLUTE_URL),
                $this->generateUrl('app_reservations_cancel', ['id' => $id], UrlGeneratorInterface::ABSOLUTE_URL),
            );
        } catch (ExternalServiceException) {
            return new Response('Payment is temporarily unavailable. Please try again later.', Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return $this->redirect($checkoutUrl);
    }

   


    #[Route('/success/{id}', name: 'app_reservations_success')]
    public function success($id, ReservationsRepository $reservationRepository): Response
    {
        // Fetch the reservation from the database using the repository
        $reservation = $reservationRepository->find($id);
    
        // If the reservation doesn't exist, throw a 404 error
        if (!$reservation) {
            throw $this->createNotFoundException('Reservation not found');
        }
        $this->denyAccessUnlessGranted('OWNER', $reservation);
    
        // Render the template and pass the reservation object to it
        return $this->render('reservations/success.html.twig', [
            'reservation' => $reservation,  // Pass the full reservation object
        ]);
    }
#[Route('/cancelp', name: 'app_reservations_cancel')]
public function cancel(): Response
{
    return $this->render('reservations/cancel.html.twig');
}




#[Route('/recu/{id}', name: 'app_reservations_recu')]
public function generateRecuPdf(ReservationsRepository $reservationsRepository, int $id, LoggerInterface $logger): Response
{
    $reservation = $reservationsRepository->find($id);

    if (!$reservation) {
        throw $this->createNotFoundException('Réservation non trouvée.');
    }
    $this->denyAccessUnlessGranted('OWNER', $reservation);

    // Configuration de DomPDF
    $pdfOptions = new Options();
    $pdfOptions->set('defaultFont', 'Arial');

    $pdfOptions->setIsRemoteEnabled(false);

    try {
        $dompdf = new Dompdf($pdfOptions);
        $html = $this->renderView('reservations/recu.html.twig', [
            'reservation' => $reservation,
        ]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $pdfOutput = $dompdf->output();
    } catch (\Throwable $exception) {
        $logger->error('Reservation receipt PDF generation failed.', [
            'reservation_id' => $reservation->getId(),
            'exception_class' => $exception::class,
        ]);

        return new Response('Unable to generate the PDF right now.', Response::HTTP_INTERNAL_SERVER_ERROR);
    }

    // Retourner le PDF en réponse Symfony
    return new Response($pdfOutput, 200, [
        'Content-Type' => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="recu_reservation_' . $reservation->getId() . '.pdf"',
    ]);
}

    
    // ajouter une affichage de reservation qu'il a fait avec le nom de l'equipement reserve et l'username de l'utilisateur d'ou il a reservé cette equipements  selon le status de reservation
   
   
   
#[Route('/new/{id}', name: 'app_reservations_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $entityManager, ReservationsRepository $reservationsRepository, Equipements $equipement, Security $security): Response
{
    // Get the currently authenticated user
    $user = $security->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException('You need to be logged in to make a reservation.');
    }

    $reservation = new Reservations();
    $reservation->setEquipement($equipement);
    $reservation->setUser($user);

    $form = $this->createForm(ReservationsType::class, $reservation);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // Vérification des réservations existantes pendant la période demandée
        $existingReservations = $reservationsRepository->findReservationsByEquipmentAndDateRange(
            $equipement,
            $reservation->getDateDebut(),
            $reservation->getDateFin()
        );

        if (count($existingReservations) > 0) {
            // Handle multiple conflicting reservations and suggest the next available date
            $nextAvailableDate = $this->getNextAvailableDate($existingReservations);

            return $this->render('reservations/new.html.twig', [
                'reservation' => $reservation,
                'form' => $form,
                'equipement' => $equipement,
                'nextAvailableDate' => $nextAvailableDate->format('Y-m-d'),
            ]);
        }

        // Calcul du prix
        $dateDebut = $reservation->getDateDebut();
        $dateFin = $reservation->getDateFin();

        if ($dateDebut && $dateFin && $dateFin > $dateDebut) {
            $diffJours = $dateDebut->diff($dateFin)->days;
            $prixTotal = $diffJours * $equipement->getPricePerDay();
            $reservation->setPrixTotal($prixTotal);
        } else {
            $reservation->setPrixTotal(0);
        }

        $reservation->setStatus(ReservationStatus::PENDING);
        $entityManager->persist($reservation);

        // Envoyer une notification au propriétaire
        $owner = $equipement->getIdUserP(); // Assurez-vous que Equipements a bien un champ owner (ManyToOne vers User)
        if ($owner) {
            $notification = new Notification();
            $notification->setUser($owner);
            $notification->setMessage("Une nouvelle réservation a été effectuée pour votre équipement : " . $equipement->getName());
            $notification->setCreatedAt(new \DateTimeImmutable());
            $notification->setViewed(false);
            $notification->setEventType(Notification::EVENT_RESERVATION_CREATED);
            $notification->setCategory(Notification::CATEGORY_RESERVATION);
            $notification->setSeverity(Notification::SEVERITY_MEDIUM);
            $notification->setReservation($reservation);

            $entityManager->persist($notification);
        }

        $entityManager->flush();

        return $this->redirectToRoute('app_reservations_index');
    }

    return $this->render('reservations/new.html.twig', [
        'reservation' => $reservation,
        'form' => $form,
        'equipement' => $equipement,
        
    ]);
}
    
    // Function to calculate the next available date based on existing conflicting reservations
    private function getNextAvailableDate(array $existingReservations): \DateTime
    {
        // Assuming reservations are sorted by end date in the repository method.
        $lastReservation = end($existingReservations); 
        $nextAvailableDate = $lastReservation->getDateFin()->modify('+1 day');
        
        return $nextAvailableDate;
    }


    #[Route('/{id}', name: 'app_reservations_show', methods: ['GET'])]
    public function show(Reservations $reservation): Response
    {
        $this->denyAccessUnlessGranted('RESERVATION_PARTICIPANT', $reservation);
        return $this->render('reservations/show.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_reservations_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Reservations $reservation, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $reservation);
        $form = $this->createForm(ReservationsType::class, $reservation);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $connection = $entityManager->getConnection();
            $connection->beginTransaction();

            try {
                $equipment = $reservation->getEquipement();
                if ($equipment !== null) {
                    $entityManager->lock($equipment, LockMode::PESSIMISTIC_WRITE);
                }

                if ($form->isValid()) {
                    $entityManager->flush();
                    $connection->commit();

                    return $this->redirectToRoute('app_reservations_index', [], Response::HTTP_SEE_OTHER);
                }

                $connection->rollBack();
            } catch (\Throwable $exception) {
                if ($connection->isTransactionActive()) {
                    $connection->rollBack();
                }

                throw $exception;
            }
        }

        return $this->render('reservations/edit.html.twig', [
            'reservation' => $reservation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_reservations_delete', methods: ['POST'])]
    public function delete(Request $request, Reservations $reservation, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $reservation);
        if ($this->isCsrfTokenValid('delete'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($reservation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_reservations_index', [], Response::HTTP_SEE_OTHER);
    }

    #[Route('/accept/{id}', name: 'reservation_accept', methods: ['POST'])]
    public function acceptReservation(Request $request, $id, EntityManagerInterface $entityManager, ValidatorInterface $validator): Response
    {
        $reservationRepository = $entityManager->getRepository(Reservations::class);
        // Récupérer la réservation et l'équipement associés
        $reservation = $reservationRepository->find($id);
        
        if (!$reservation) {
            // Si la réservation n'existe pas
            throw $this->createNotFoundException('Reservation not found.');
        }
        $this->denyAccessUnlessGranted('EQUIPMENT_OWNER', $reservation);

        if (!$this->isCsrfTokenValid('reservation_accept'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // Récupérer l'équipement associé à la réservation
        $equipment = $reservation->getEquipement();

        $connection = $entityManager->getConnection();
        $previousStatus = $reservation->getStatus();
        $previousConfirmedAt = $reservation->getConfirmedAt();
        $connection->beginTransaction();

        try {
            $entityManager->lock($equipment, LockMode::PESSIMISTIC_WRITE);
            $reservation->setStatus(ReservationStatus::CONFIRMED)
                ->setConfirmedAt(new \DateTimeImmutable());

            $violations = $validator->validate($reservation);
            if (count($violations) > 0) {
                $connection->rollBack();
                $reservation->setStatus($previousStatus)->setConfirmedAt($previousConfirmedAt);
                $this->addFlash('error', (string) $violations[0]->getMessage());

                return $this->redirectToRoute('app_reservations_index');
            }

            $notification = new Notification();
            $notification->setMessage('Votre Reservation de  ' . $equipment->getName() . ' est accepté.')
                ->setUser($reservation->getUser())
                ->setCreatedAt(new \DateTimeImmutable())
                ->setViewed(false)
                ->setEventType(Notification::EVENT_RESERVATION_ACCEPTED)
                ->setCategory(Notification::CATEGORY_RESERVATION)
                ->setSeverity(Notification::SEVERITY_MEDIUM)
                ->setReservation($reservation);

            $entityManager->persist($notification);
            $entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            throw $exception;
        }

        // Ajouter un message flash pour indiquer que la réservation a été acceptée
        $this->addFlash('success', 'Reservation accepted successfully.');

        return $this->redirectToRoute('app_reservations_index');
    }
#[Route('/reject/{id}', name: 'reservation_reject', methods: ['POST'])]
public function rejectReservation(Request $request, $id, EntityManagerInterface $entityManager): Response
{
    $reservationRepository = $entityManager->getRepository(Reservations::class);
    
    // Récupérer la réservation
    $reservation = $reservationRepository->find($id);
    
    if (!$reservation) {
        throw $this->createNotFoundException('Reservation not found.');
    }
    $this->denyAccessUnlessGranted('EQUIPMENT_OWNER', $reservation);

    if (!$this->isCsrfTokenValid('reservation_reject'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
        throw $this->createAccessDeniedException('Invalid CSRF token.');
    }

    // Récupérer l'équipement associé
    $equipment = $reservation->getEquipement();

    // Mettre à jour le statut de la réservation
    $reservation->setStatus(ReservationStatus::REJECTED);

    // Créer une notification pour informer l'utilisateur
    $notification = new Notification();
    $notification->setMessage('Votre réservation de ' . $equipment->getName() . ' a été rejetée.')
                 ->setUser($reservation->getUser()) // Associer la notification au bon utilisateur
                 ->setCreatedAt(new \DateTimeImmutable()) // Date actuelle
                 ->setViewed(false) // Notification non lue
                 ->setEventType(Notification::EVENT_RESERVATION_REJECTED)
                 ->setCategory(Notification::CATEGORY_RESERVATION)
                 ->setSeverity(Notification::SEVERITY_MEDIUM)
                 ->setReservation($reservation);
               

    // Enregistrer les modifications
    $entityManager->persist($notification);
    $entityManager->flush();

    // Ajouter un message flash pour informer l'administrateur
    $this->addFlash('success', 'Reservation rejected successfully.');

    return $this->redirectToRoute('app_reservations_index');
}
#[Route('/cancel/{id}', name: 'reservation_cancel', methods: ['POST'])]
public function cancelReservation(Request $request, $id, EntityManagerInterface $entityManager, Security $security): Response
{
    $reservationRepository = $entityManager->getRepository(Reservations::class);
    
    // Retrieve the reservation
    $reservation = $reservationRepository->find($id);

    if (!$reservation) {
        $this->addFlash('error', 'Réservation introuvable.');
        return $this->redirectToRoute('app_reservations_index');
    }

    // Get the current user
    $user = $security->getUser();
    if (!$user || $reservation->getUser() !== $user) {
        $this->addFlash('error', 'Vous ne pouvez annuler que vos propres réservations.');
        return $this->redirectToRoute('app_reservations_index');
    }

    if (!$this->isCsrfTokenValid('reservation_cancel'.$reservation->getId(), $request->getPayload()->getString('_token'))) {
        throw $this->createAccessDeniedException('Invalid CSRF token.');
    }

    // Update the reservation status
    $reservation->setStatus(ReservationStatus::CANCELLED)
        ->setCancelledAt(new \DateTimeImmutable());

    $equipment = $reservation->getEquipement();

    // Create a notification for the equipment owner
    $owner = $equipment->getIdUserP();
    if ($owner) {
        $notification = new Notification();
        $notification->setUser($owner);
        $notification->setMessage(
            "La réservation de votre équipement '{$equipment->getName()}' a été annulée par {$reservation->getUser()->getUsername()}."
        );
        $notification->setCreatedAt(new \DateTimeImmutable());
        $notification->setViewed(false);
        $notification->setEventType(Notification::EVENT_RESERVATION_CANCELLED);
        $notification->setCategory(Notification::CATEGORY_RESERVATION);
        $notification->setSeverity(Notification::SEVERITY_MEDIUM);
        $notification->setReservation($reservation);
     
        $entityManager->persist($notification);
    }

    $entityManager->flush();

    $this->addFlash('success', 'Réservation annulée avec succès.');

    return $this->redirectToRoute('app_reservations_index');
}


}
