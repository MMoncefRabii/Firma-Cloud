<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Operation;
use App\Entity\User;

use App\Form\OperationType;
use App\Repository\OperationRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;

#[Route('/operation')]
#[IsGranted('ROLE_USER')]
final class OperationController extends AbstractController
{
    #[Route(name: 'app_operation_index', methods: ['GET'])]
    public function index(OperationRepository $operationRepository): Response
    {
        $operations = $this->operationsVisibleToCurrentUser($operationRepository);
        return $this->render('operation/index.html.twig', [
            'operations' => $operations,
        ]);
    }

    #[Route('/new', name: 'app_operation_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        $operation = new Operation();
        $form = $this->createForm(OperationType::class, $operation, [
            'user' => $user,
            'include_all' => $this->isGranted('ROLE_ADMIN'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();
            if ($data->getIdRevenu() === null && $data->getIdDepense() === null) {
                $this->addFlash('error', 'An operation must be linked to an owned income or expense.');

                return $this->render('operation/new.html.twig', [
                    'operation' => $operation,
                    'form' => $form,
                    'errors' => ['operation' => ['An operation must be linked to an owned income or expense.']],
                ]);
            }
            if ($data->getIdRevenu() !== null) {
                $this->denyAccessUnlessGranted('OWNER', $data->getIdRevenu());
                $operation->setIdRevenu($data->getIdRevenu());
                $operation->setDateOperation($data->getIdRevenu()->getDateRevenu()); 
                
               // $operation->setIdRevenu(null); // S'assurer qu'il n'y a pas de dépense liée
            }
    
            // Si une dépense est sélectionnée, on ne lie pas de revenu
            if ($data->getIdDepense() !== null) {
                $this->denyAccessUnlessGranted('OWNER', $data->getIdDepense());
                $operation->setIdDepense($data->getIdDepense());
                $operation->setDateOperation($data->getIdDepense()->getDateDepense()); 
                //$operation->setIdDepense(null); // S'assurer qu'il n'y a pas de revenu lié
            }
            $entityManager->persist($operation);
            $entityManager->flush();
            $this->addFlash('success', 'Opération ajoutée avec succès!');

            return $this->redirectToRoute('app_operation_new', [], Response::HTTP_SEE_OTHER);
        }
        else {
            // Collect validation errors and store them in a flash message
            $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $fieldName = $error->getOrigin()?->getName() ?: 'Global';
            $errors[$fieldName][] = $error->getMessage();
        }
    }

        return $this->render('operation/new.html.twig', [
            'operation' => $operation,
            'form' => $form,
            'errors' => $errors ,
        ]);
    }

    #[Route('/{id}', name: 'app_operation_show', methods: ['GET'])]
    public function show(Operation $operation): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $operation);
        return $this->render('operation/show.html.twig', [
            'operation' => $operation,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_operation_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Operation $operation, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $operation);
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $form = $this->createForm(OperationType::class, $operation, [
            'user' => $user,
            'include_all' => $this->isGranted('ROLE_ADMIN'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($operation->getIdRevenu() !== null) {
                $this->denyAccessUnlessGranted('OWNER', $operation->getIdRevenu());
            }
            if ($operation->getIdDepense() !== null) {
                $this->denyAccessUnlessGranted('OWNER', $operation->getIdDepense());
            }
            $entityManager->flush();

            return $this->redirectToRoute('app_operation_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('operation/edit.html.twig', [
            'operation' => $operation,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_operation_delete', methods: ['POST'])]
    public function delete(Request $request, Operation $operation, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $operation);
        if ($this->isCsrfTokenValid('delete'.$operation->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($operation);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_operation_index', [], Response::HTTP_SEE_OTHER);
    }
 


    #[Route('/statistiques', name: 'app_operation_statistiques', methods: ['GET'])]
    public function statistiques(OperationRepository $operationRepository): JsonResponse
    {
        $operations = $this->operationsVisibleToCurrentUser($operationRepository);
        $revenus = [];
        $depenses = [];
    
        foreach ($operations as $operation) {
            $date = $operation->getDate()->format('Y-m-d');
            $revenus[$date] = ($revenus[$date] ?? 0) + ($operation->getIdRevenu() ? $operation->getIdRevenu()->getMontantRevenu() : 0);
            $depenses[$date] = ($depenses[$date] ?? 0) + ($operation->getIdDepense() ? $operation->getIdDepense()->getMontantDepense() : 0);
        }
    
        return new JsonResponse(['revenus' => $revenus, 'depenses' => $depenses]);
    }

    /**
     * @return list<Operation>
     */
    private function operationsVisibleToCurrentUser(OperationRepository $operationRepository): array
    {
        $operations = $operationRepository->findAll();
        if ($this->isGranted('ROLE_ADMIN')) {
            return $operations;
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return array_values(array_filter(
            $operations,
            fn (Operation $operation): bool => $this->isGranted('OWNER', $operation)
        ));
    }
    

}
