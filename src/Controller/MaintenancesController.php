<?php

namespace App\Controller;

use App\Entity\Infrastructures;
use App\Entity\Maintenances;
use App\Entity\User;
use App\Form\MaintenancesType;
use App\Repository\MaintenancesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use App\Repository\InfrastructuresRepository;

#[Route('/maintenances')]
final class MaintenancesController extends AbstractController
{
    #[Route(name: 'app_maintenances_index', methods: ['GET'])]
public function index(MaintenancesRepository $maintenancesRepository, InfrastructuresRepository $infrastructureRepository, Security $security): Response
{
    $user = $security->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }

    $infrastructures = $infrastructureRepository->findBy(
        $security->isGranted('ROLE_ADMIN') ? [] : ['idUser' => $user]
    );

    // Extract infrastructure IDs
    $infrastructureIds = array_map(fn($infra) => $infra->getId(), $infrastructures);

    // Get maintenances for these infrastructures
    $maintenances = $maintenancesRepository->findBy(['infrastructure' => $infrastructureIds]);

    return $this->render('maintenances/index.html.twig', [
        'maintenances' => $maintenances,
    ]);
}
#[Route('/stats', name: 'app_maintenances_stats', methods: ['GET'])]
public function stats(MaintenancesRepository $maintenancesRepository, Security $security): Response
{
    $user = $security->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }
    $owner = $security->isGranted('ROLE_ADMIN') ? null : $user;

    // Nombre total de maintenances
    $totalMaintenances = $maintenancesRepository->countForOwner($owner);

    // Nombre de maintenances par type
    $maintenancesByType = $maintenancesRepository->getCountByType($owner);

    // Nombre de maintenances par état
    $maintenancesByEtat = $maintenancesRepository->getCountByEtat($owner);

    // Moyenne du coût de maintenance
    $averageCost = $maintenancesRepository->getAverageCost($owner);

    return $this->render('maintenances/stats.html.twig', [
        'totalMaintenances' => $totalMaintenances,
        'maintenancesByType' => $maintenancesByType,
        'maintenancesByEtat' => $maintenancesByEtat,
        'averageCost' => $averageCost,
    ]);
}

    #[Route('/new', name: 'app_maintenances_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, Security $security): Response
    {
        if (!$security->getUser() instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $maintenance = new Maintenances();
        $infrastructureId = $request->query->get('infrastructureId');
    
        // Check if infrastructureId is passed in the URL
        if (!$infrastructureId) {
            throw $this->createNotFoundException("Infrastructure ID is required.");
        }
    
        // Find the Infrastructure entity based on the passed ID
        $infrastructure = $entityManager->getRepository(Infrastructures::class)->find($infrastructureId);
        if (!$infrastructure) {
            throw $this->createNotFoundException("Infrastructure not found.");
        }
        $this->denyAccessUnlessGranted('OWNER', $infrastructure);
    
        // Set the infrastructure to the maintenance object (many-to-one relation)
        $maintenance->setInfrastructure($infrastructure);
    
        // Create and handle the form
        $form = $this->createForm(MaintenancesType::class, $maintenance);
        $form->handleRequest($request);
    
        // Initialize an array to hold validation errors
        $errors = [];
    
        // Check if form is submitted and valid
        if ($form->isSubmitted() && $form->isValid()) {
            // Ensure that the maintenance date is set, if not set it to today's date
            if (!$maintenance->getDateMaintenance()) {
                $maintenance->setDateMaintenance(new \DateTime()); // Default to today's date
            }
            $infrastructure->setEtatInfrastructure('en maintenance');
    
            // Persist the maintenance entity to the database
            $entityManager->persist($maintenance);
            $entityManager->flush();
    
            // Redirect to the index page after successful creation
            return $this->redirectToRoute('app_maintenances_index', [], Response::HTTP_SEE_OTHER);
        }
    
        // Collect validation errors from the form
        foreach ($form->getErrors(true) as $error) {
            // Get the field name or use 'Global' for non-field specific errors
            $fieldName = $error->getOrigin()?->getName() ?: 'Global';
            $errors[$fieldName][] = $error->getMessage();
        }
    
        // Render the form along with any validation errors
        return $this->render('maintenances/new.html.twig', [
            'maintenance' => $maintenance,
            'form' => $form->createView(),  // Make sure to use createView() for rendering the form
            'errors' => $errors,
        ]);
    }

    #[Route('/{id}', name: 'app_maintenances_show', methods: ['GET'])]
    public function show(Maintenances $maintenance): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $maintenance);
        return $this->render('maintenances/show.html.twig', [
            'maintenance' => $maintenance,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_maintenances_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Maintenances $maintenance, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $maintenance);
        $form = $this->createForm(MaintenancesType::class, $maintenance);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_maintenances_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('maintenances/edit.html.twig', [
            'maintenance' => $maintenance,
            'form' => $form->createView(),
        ]);
    }
   

    #[Route('/{id}', name: 'app_maintenances_delete', methods: ['POST'])]
    public function delete(Request $request, Maintenances $maintenance, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $maintenance);
        if ($this->isCsrfTokenValid('delete'.$maintenance->getId(), $request->request->get('_token'))) {
            $entityManager->remove($maintenance);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_maintenances_index', [], Response::HTTP_SEE_OTHER);
    }
   
}
