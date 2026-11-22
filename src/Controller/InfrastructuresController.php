<?php

namespace App\Controller;

use App\Entity\Infrastructures;
use App\Form\InfrastructuresType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;
use App\Repository\MaintenancesRepository;
use Symfony\Component\Security\Core\Security;
use App\Repository\InfrastructuresRepository;


#[Route('/infrastructures')]
final class InfrastructuresController extends AbstractController
{
    private $entityManager;

    public function __construct(EntityManagerInterface $entityManager)
    {
        $this->entityManager = $entityManager;
    }
    #[Route( name: 'app_infrastructures')]
public function liste_infrastructures(EntityManagerInterface $entityManager, Security $security): Response
{
    $user = $security->getUser();
    $infrastructures = $entityManager->getRepository(Infrastructures::class)->findBy(['idUser' => $user]);

  

    return $this->render('BackOffice/Infrastructures_Maintenances/infrastructures.html.twig', [
        'infrastructures' => $infrastructures , // Make sure this matches the variable name in Twig
    ]);
}
#[Route('/stats', name: 'app_infrastructures_stats', methods: ['GET'])]
public function stats(InfrastructuresRepository $infrastructuresRepository): Response
{
    // Nombre d'infrastructures par type
    $infrastructuresByType = $infrastructuresRepository->countInfrastructuresByType();

    // Nombre d'infrastructures par état
    $infrastructuresByEtat = $infrastructuresRepository->countInfrastructuresByEtat();

    return $this->render('BackOffice/Infrastructures_Maintenances/stats.html.twig', [
        'infrastructuresByType' => $infrastructuresByType,
        'infrastructuresByEtat' => $infrastructuresByEtat,
    ]);
}
    #[Route('/infrastructures/add', name: 'app_infrastructures_add')]
    public function addInfrastructure(Request $request, EntityManagerInterface $entityManager): Response
    {
        $infrastructure = new Infrastructures();
        $form = $this->createForm(InfrastructuresType::class, $infrastructure);

        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($infrastructure);
            $entityManager->flush();

           # return $this->redirectToRoute('infrastructure_list'); // Change to your actual list route
        
        $this->addFlash('success', 'Infrastructure ajoutée avec succés!');
        return $this->redirectToRoute('app_infrastructures_add');}
     else {
        // Collect validation errors and store them in a flash message
        $errors = [];
    foreach ($form->getErrors(true) as $error) {
        $fieldName = $error->getOrigin()?->getName() ?: 'Global';
        $errors[$fieldName][] = $error->getMessage();
    }
    }
    return $this->render('BackOffice/Infrastructures_Maintenances/addInfrastructure.html.twig', [
        'form' => $form->createView(),
        'errors' => $errors ,
        
    ]);
}




   

  
#[Route('/infrastructures/{id}/edit', name: 'app_infrastructures_edit')]
public function editInfrastructure(Infrastructures $infrastructure, Request $request, EntityManagerInterface $entityManager): Response
{
    $form = $this->createForm(InfrastructuresType::class, $infrastructure);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // If form is valid, persist changes and redirect
        $entityManager->flush();
        $this->addFlash('success', 'Infrastructure modifier avec succés!');
   
        return $this->redirectToRoute('app_infrastructures');
    } else {
        // Collect validation errors and store them in a flash message
        $errors = [];
    foreach ($form->getErrors(true) as $error) {
        $fieldName = $error->getOrigin()?->getName() ?: 'Global';
        $errors[$fieldName][] = $error->getMessage();
    }
    return $this->render('BackOffice/Infrastructures_Maintenances/editInfrastructure.html.twig', [
        
        'form' => $form->createView(),
        'errors'=> $errors,
    ]);
    }

    
}


#[Route('/infrastructures/delete_infra/{id}', name: 'app_infrastructures_delete', methods: ['POST', 'DELETE'])]
public function deleteInfrastructures(int $id, EntityManagerInterface $entityManager, Request $request): Response
{
    $infrastructure = $entityManager->find(Infrastructures::class, $id);

    if (!$infrastructure) {
        $this->addFlash('error', 'Infrastructure not found!');
        return $this->redirectToRoute('app_infrastructures');
    }

    // Vérifier le token CSRF pour empêcher la suppression non autorisée
    if (!$this->isCsrfTokenValid('delete' . $id, $request->request->get('_token'))) {
        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirectToRoute('app_infrastructures');
    }

    $entityManager->remove($infrastructure);
    $entityManager->flush();

    $this->addFlash('success', 'Infrastructure supprimée avec succès!');
    
    return $this->redirectToRoute('app_infrastructures');
}

#[Route('/{id}', name: 'app_infra_show', methods: ['GET'])]
    public function show(Infrastructures $infrastructure): Response
    {
        return $this->render('BackOffice/Infrastructures_Maintenances/show.html.twig', [
            'infrastructure' => $infrastructure,
        ]);
    }
    #[Route('/infrastructure/{id}/maintenances', name: 'app_infrastructure_maintenances')]
    public function showMaintenances(int $id, MaintenancesRepository $maintenancesRepository): Response
    {
        $infrastructure = $this->entityManager
        ->getRepository(Infrastructures::class)
        ->find($id);

    if (!$infrastructure) {
        throw $this->createNotFoundException('Infrastructure non trouvée');
    }

    // Récupérer les maintenances associées à cette infrastructure
    $maintenances = $maintenancesRepository->findBy(['infrastructure' => $infrastructure]);

    // Afficher la liste des maintenances dans une vue
    return $this->render('BackOffice/Infrastructures_Maintenances/maintenances.html.twig', [
        'infrastructure' => $infrastructure,
        'maintenances' => $maintenances,
    ]);
}
}


  
    

