<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Infrastructures;
use App\Entity\Enum\TaskType;
use App\Entity\User;
use App\Form\InfrastructuresType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\SecurityBundle\Security;
use App\Repository\InfrastructuresRepository;


#[Route('/infrastructures')]
#[IsGranted('ROLE_USER')]
final class InfrastructuresController extends AbstractController
{
    #[Route( name: 'app_infrastructures')]
public function liste_infrastructures(EntityManagerInterface $entityManager, Security $security): Response
{
    $user = $security->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }
    $infrastructures = $entityManager->getRepository(Infrastructures::class)->findBy(['idUser' => $user]);

  

    return $this->render('BackOffice/Infrastructures_Maintenances/infrastructures.html.twig', [
        'infrastructures' => $infrastructures , // Make sure this matches the variable name in Twig
    ]);
}
#[Route('/stats', name: 'app_infrastructures_stats', methods: ['GET'])]
public function stats(InfrastructuresRepository $infrastructuresRepository, Security $security): Response
{
    $user = $security->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }
    $owner = $security->isGranted('ROLE_ADMIN') ? null : $user;

    // Nombre d'infrastructures par type
    $infrastructuresByType = $infrastructuresRepository->countInfrastructuresByType($owner);

    // Nombre d'infrastructures par état
    $infrastructuresByEtat = $infrastructuresRepository->countInfrastructuresByEtat($owner);

    return $this->render('BackOffice/Infrastructures_Maintenances/stats.html.twig', [
        'infrastructuresByType' => $infrastructuresByType,
        'infrastructuresByEtat' => $infrastructuresByEtat,
    ]);
}
    #[Route('/infrastructures/add', name: 'app_infrastructures_add')]
    public function addInfrastructure(Request $request, EntityManagerInterface $entityManager, Security $security): Response
    {
        $user = $security->getUser();
        if (!$user instanceof User) {
            return $this->json(['error' => 'You must be logged in to create an infrastructure.'], Response::HTTP_FORBIDDEN);
        }

        $infrastructure = new Infrastructures();
        $infrastructure->setIdUser($user);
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
    $this->denyAccessUnlessGranted('OWNER', $infrastructure);
    $wasReusable = $infrastructure->isReusable();
    $form = $this->createForm(InfrastructuresType::class, $infrastructure);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        if (!$infrastructure->isReusable() && $infrastructure->getProjects()->count() > 1) {
            $infrastructure->setReusable($wasReusable);
            $form->get('reusable')->addError(new \Symfony\Component\Form\FormError('Remove this infrastructure from all but one project before making it exclusive.'));
        } else {
            $entityManager->flush();
            $this->addFlash('success', 'Infrastructure modifier avec succés!');

            return $this->redirectToRoute('app_infrastructures');
        }
    }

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


#[Route('/infrastructures/delete_infra/{id}', name: 'app_infrastructures_delete', methods: ['POST', 'DELETE'])]
public function deleteInfrastructures(int $id, EntityManagerInterface $entityManager, Request $request): Response
{
    $infrastructure = $entityManager->find(Infrastructures::class, $id);

    if (!$infrastructure) {
        $this->addFlash('error', 'Infrastructure not found!');
        return $this->redirectToRoute('app_infrastructures');
    }
    $this->denyAccessUnlessGranted('OWNER', $infrastructure);

    // Vérifier le token CSRF pour empêcher la suppression non autorisée
    if (!$this->isCsrfTokenValid('delete' . $id, $request->request->get('_token'))) {
        $this->addFlash('error', 'Invalid CSRF token.');
        return $this->redirectToRoute('app_infrastructures');
    }

    foreach ($infrastructure->getProjects() as $project) {
        foreach ($project->getTasks() as $task) {
            if ($task->getType() === TaskType::MAINTENANCE) {
                $this->addFlash('error', 'Move or complete the project maintenance tasks before deleting this infrastructure.');

                return $this->redirectToRoute('app_infrastructures');
            }
        }
    }

    $entityManager->remove($infrastructure);
    $entityManager->flush();

    $this->addFlash('success', 'Infrastructure supprimée avec succès!');
    
    return $this->redirectToRoute('app_infrastructures');
}

#[Route('/{id}', name: 'app_infra_show', methods: ['GET'])]
    public function show(Infrastructures $infrastructure): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $infrastructure);
        return $this->render('BackOffice/Infrastructures_Maintenances/show.html.twig', [
            'infrastructure' => $infrastructure,
        ]);
    }
}


  
    
