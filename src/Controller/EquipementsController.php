<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Equipements;
use App\Entity\User;
use App\Form\EquipementsType;
use App\Repository\EquipementsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\File\Exception\FileException;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\Notification;

use App\Entity\Reservations;


#[Route('/equipements')]
#[IsGranted('ROLE_USER')]
final class EquipementsController extends AbstractController
{


    // afichage de tout les equipements 
    #[Route(name: 'app_equipements_index', methods: ['GET'])]
    public function index(EquipementsRepository $equipementsRepository, Security $security): Response
    {
        // Get the logged-in user
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
    
        // Retrieve only the equipements associated with the logged-in user
        $equipements = $equipementsRepository->findBy(['idUserP' => $user]);
    
        return $this->render('equipements/index.html.twig', [
            'equipements' => $equipements,
           
        ]);
    }

    

// ajout d'une nouvelle equippement 

#[Route('/new', name: 'app_equipements_new', methods: ['GET', 'POST'])]
  
public function new(Request $request, EntityManagerInterface $entityManager, KernelInterface $kernel, LoggerInterface $logger): Response
{
    $user = $this->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException('You must be logged in to create equipment.');
    }

    $equipement = new Equipements();
    $form = $this->createForm(EquipementsType::class, $equipement);
    $form->handleRequest($request);

    $errors = [];

    if ($form->isSubmitted() && $form->isValid()) {

        // Assigner l'utilisateur connecté à l'équipement
        $equipement->setIdUserP($user);
        // Handle image upload
        $imageFile = $form->get('imageFile')->getData();
        $imagePath = $this->handleImageUpload($imageFile, $kernel, $logger);

        if ($imagePath) {
            $equipement->setImagePath($imagePath);
        } else {
            // Add flash message for image upload failure
            $this->addFlash('error', 'Échec du téléchargement de l\'image.');
            return $this->render('equipements/new.html.twig', [
                'form' => $form->createView(),
                'equipement' => $equipement,
            ]);
        }

        // Persist and flush the new equipment
        $entityManager->persist($equipement);
        $entityManager->flush();

        // Add flash message for success
        $this->addFlash('success', 'Équipement ajouté avec succès!');
        
        // Redirect to the index route (no need to pass flash message through the URL)
        return $this->redirectToRoute('app_equipements_new');
    } else {
        // Collect validation errors and store them in a flash message if any
        foreach ($form->getErrors(true) as $error) {
            $fieldName = $error->getOrigin()?->getName() ?: 'Global';
            $errors[$fieldName][] = $error->getMessage();
        }
    }

    // Render the form with any errors
    return $this->render('equipements/new.html.twig', [
        'form' => $form->createView(),
        'equipement' => $equipement,
        'errors' => $errors,  // Pass validation errors to the template
    ]);
} 

// fonction d'upload d'un equipements

private function handleImageUpload($imageFile, KernelInterface $kernel, LoggerInterface $logger): ?string
{
    if (!$imageFile) {
        return null; // No file provided
    }

    // Define the upload directory path relative to the public folder
    $uploadsDirectory = $kernel->getProjectDir() . '/public/uploads/equipements';
    
    // Ensure the directory exists or create it
    if (!is_dir($uploadsDirectory)) {
        mkdir($uploadsDirectory, 0777, true); // 0777 permissions for full access
    }

    // Create a unique filename for the uploaded image
    $newFilename = uniqid() . '.' . $imageFile->guessExtension();

    try {
        // Move the uploaded file to the target directory
        $imageFile->move($uploadsDirectory, $newFilename);

        // Return the relative path to the uploaded image
        return '/uploads/equipements/' . $newFilename;
    } catch (FileException $e) {
        $logger->error('Equipment image upload failed.', ['exception' => $e]);
        return null;
    }
}
    

// modification d'une equipements

    #[Route('/{id}/edit', name: 'app_equipements_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Equipements $equipement, EntityManagerInterface $entityManager, KernelInterface $kernel, LoggerInterface $logger): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $equipement);
        $form = $this->createForm(EquipementsType::class, $equipement);
        $form->handleRequest($request);
    
        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();
    
            if ($imageFile) {
                $uploadsDirectory = $kernel->getProjectDir() . '/public/uploads/equipements';
                $newFilename = uniqid() . '.' . $imageFile->guessExtension();
    
                // Validate file type
                $validMimeTypes = ['image/jpeg', 'image/png', 'image/gif'];
                if (!in_array($imageFile->getMimeType(), $validMimeTypes)) {
                    $this->addFlash('error', 'Invalid file type. Only JPG, PNG, or GIF are allowed.');
                    return $this->render('equipements/edit.html.twig', [
                        'equipement' => $equipement,
                        'form' => $form,
                    ]);
                }
    
                try {
                    // Delete old image if it exists
                    if ($equipement->getImagePath()) {
                        $oldImagePath = $kernel->getProjectDir() . '/public' . $equipement->getImagePath();
                        if (file_exists($oldImagePath)) {
                            unlink($oldImagePath);
                        }
                    }
    
                    // Upload new image
                    $imageFile->move($uploadsDirectory, $newFilename);
                    $equipement->setImagePath('/uploads/equipements/' . $newFilename);
                } catch (FileException $e) {
                    $logger->error('Image upload failed.', ['exception' => $e]);
                    $this->addFlash('error', 'Image upload failed. Please try again.');
                    return $this->render('equipements/edit.html.twig', [
                        'equipement' => $equipement,
                        'form' => $form,
                    ]);
                }
            }
    
            // Persist the changes
            $entityManager->flush();
            $this->addFlash('success', 'Équipement modifié avec succès!');
    
            // Redirect to the index page
           return $this->redirectToRoute('app_equipements_new');
        } else {
            // Collect validation errors and store them in a flash message
            $errors = [];
            foreach ($form->getErrors(true) as $error) {
                $fieldName = $error->getOrigin()?->getName() ?: 'Global';
                $errors[$fieldName][] = $error->getMessage();
            }
           
        }
    
        // Render the form with errors
        return $this->render('equipements/edit.html.twig', [
            'equipement' => $equipement,
        'form' => $form->createView(),
        'errors' => $errors,
        ]);
    }


    // allocation d'une equippement
    
   
    #[Route('/allocation', name: 'aloue')]
    public function alouePage(Request $request, EquipementsRepository $equipementsRepository): Response
    {
        // Get the search query from the request
        $searchQuery = $request->query->get('search', '');
    
        // Get the sorting order from the request (default is ASC)
        $order = $request->query->get('order', 'ASC');
    
        // Validate the order (only ASC or DESC are valid)
        if (!in_array($order, ['ASC', 'DESC'])) {
            $order = 'ASC';
        }
    
        // Build the query to fetch equipment based on the search and order
        $queryBuilder = $equipementsRepository->createQueryBuilder('e')
            ->where('e.name LIKE :search')
            ->setParameter('search', '%' . $searchQuery . '%')
            ->orderBy('e.pricePerDay', $order);  // Sorting by price
    
        // Get the result of the query
        $equipements = $queryBuilder->getQuery()->getResult();
    
        // Render the template and pass the necessary variables
        return $this->render('FrontOffice/Infrastructures_Maintenances/shopallocation.html.twig', [
            'equipements' => $equipements,
            'search' => $searchQuery,
            'order' => $order, // Pass the sorting order to the template
        ]);
    }
    


// suppresion d'une equipement
#[Route('/{id}/delete', name: 'app_equipements_delete', methods: ['DELETE'])]
public function delete(Request $request, Equipements $equipement, EntityManagerInterface $entityManager, KernelInterface $kernel): Response
{
    $this->denyAccessUnlessGranted('OWNER', $equipement);
    if (!$this->isCsrfTokenValid('delete'.$equipement->getId(), $request->getPayload()->getString('_token'))) {
        throw $this->createAccessDeniedException('Invalid CSRF token.');
    }

    // Récupérer toutes les réservations associées à cet équipement
    $reservationRepository = $entityManager->getRepository(Reservations::class);
    $reservations = $reservationRepository->findBy(['equipement' => $equipement]);

    // Récupérer les notifications associées aux réservations
    $notificationRepository = $entityManager->getRepository(Notification::class);
    foreach ($reservations as $reservation) {
        // Trouver les notifications liées à cette réservation
        $notifications = $notificationRepository->findBy(['reservation' => $reservation]);

        // Supprimer les notifications associées à cette réservation
        foreach ($notifications as $notification) {
            $entityManager->remove($notification);
        }
    }

    // Créer une notification pour chaque utilisateur ayant réservé cet équipement
    foreach ($reservations as $reservation) {
        $notification = new Notification();
        $notification->setMessage('L\'équipement "' . $equipement->getName() . '" que vous avez réservé n\'est plus disponible.')
            ->setUser($reservation->getUser())
            ->setCreatedAt(new \DateTimeImmutable())
            ->setViewed(false)
            ->setEventType(Notification::EVENT_EQUIPMENT_UNAVAILABLE)
            ->setCategory(Notification::CATEGORY_EQUIPMENT)
            ->setSeverity(Notification::SEVERITY_MEDIUM);

        $entityManager->persist($notification);
    }

    // Supprimer les réservations associées à cet équipement
    foreach ($reservations as $reservation) {
        $entityManager->remove($reservation);
    }

    // Supprimer l'image associée à l'équipement s'il y en a une
    if ($equipement->getImagePath()) {
        $imagePath = $kernel->getProjectDir() . '/public/uploads' . $equipement->getImagePath();
        if (file_exists($imagePath)) {
            unlink($imagePath);
        }
    }

    // Supprimer l'équipement de la base de données
    $entityManager->remove($equipement);

    // Persister toutes les modifications
    $entityManager->flush();

    // Ajouter un message flash pour informer l'administrateur
    $this->addFlash('success', 'Équipement supprimé avec succès!');

    // Redirection vers la liste des équipements
    return $this->redirectToRoute('app_equipements_index');
}


   
// calcul prix d'une equippements
#[Route('/price/{id}', name: 'equipement_price', methods: ['GET'])]
public function getEquipementPrice(Equipements $equipement): JsonResponse
{
    return $this->json([
        'prixParJour' => $equipement->getPricePerDay(),
    ]);
}
// voir details d'une equipement
#[Route('/{id}', name: 'app_equipements_show', methods: ['GET'])]
    public function show(Equipements $equipement): Response
    {
        return $this->render('equipements/show.html.twig', [
            'equipement' => $equipement,
        ]);
    }
   


}
