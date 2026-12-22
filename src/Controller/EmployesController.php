<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Employes;
use App\Entity\Enum\TaskType;
use App\Entity\User;
use App\Service\EfficiencyService;
use App\Form\EmployesType;
use App\Repository\EmployesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;

use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\JsonResponse;


#[IsGranted('ROLE_ADMIN')]
final class EmployesController extends AbstractController
{
    private $efficiencyService;

    public function __construct(EfficiencyService $efficiencyService)
    {
        $this->efficiencyService = $efficiencyService;
    }

    #[Route('/ressources/humaines', name: 'list_ressources_humaines', methods: ['GET'])]
    public function index(EmployesRepository $employesRepository, Security $security): Response
    {
        $user = $security->getUser(); // Récupérer l'utilisateur connecté
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('BackOffice/Ressources_Production/Employes/index.html.twig', [
            'employes' => $employesRepository->findBy(['idUser' => $user, ]),
        ]);
    }

    #[Route('/ressources/humaines/new', name: 'app_employes_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, Security $security): Response
    {
        $employe = new Employes();

        $user = $security->getUser(); // Récupérer l'utilisateur connecté
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to create an employee.');
        }
        $employe->setIdUser($user); // Associer l employe à l'utilisateur

        $form = $this->createForm(EmployesType::class, $employe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                $newFilename = uniqid().'.'.$imageFile->guessExtension();
                $imageFile->move(
                    $this->getParameter('uploads_directory'), // Défini dans services.yaml
                    $newFilename
                );
                $employe->setImage($newFilename); // Stocke le chemin de l'image
            }
            $entityManager->persist($employe);
            $entityManager->flush();
            $this->addFlash('success', 'Opération ajoutée avec succès!');

            return $this->redirectToRoute('list_ressources_humaines', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('BackOffice/Ressources_Production/Employes/new.html.twig', [
            'employe' => $employe,
            'form' => $form,
        ]);
    }

    #[Route('/ressources/humaines/{id}', name: 'app_employes_show', methods: ['GET'])]
    public function show(Employes $employe): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $employe);
        return $this->render('BackOffice/Ressources_Production/Employes/show.html.twig', [
            'employe' => $employe,
        ]);
    }

    #[Route('/ressources/humaines/{id}/edit', name: 'app_employes_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Employes $employe, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $employe);
        $form = $this->createForm(EmployesType::class, $employe);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('list_ressources_humaines', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('BackOffice/Ressources_Production/Employes/edit.html.twig', [
            'employe' => $employe,
            'form' => $form,
        ]);
    }

    #[Route('/ressources/humaines/{id}', name: 'app_employes_delete', methods: ['POST'])]
    public function delete(Request $request, Employes $employe, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $employe);
        if ($this->isCsrfTokenValid('delete'.$employe->getId(), $request->getPayload()->getString('_token'))) {
            foreach ($employe->getTasks() as $task) {
                if ($task->getType() === TaskType::MAINTENANCE && $task->getEmployees()->count() === 1) {
                    $this->addFlash('error', 'Reassign this maintenance task before deleting its only assigned employee.');

                    return $this->redirectToRoute('list_ressources_humaines', [], Response::HTTP_SEE_OTHER);
                }
            }

            $entityManager->remove($employe);
            $entityManager->flush();
        }

        return $this->redirectToRoute('list_ressources_humaines', [], Response::HTTP_SEE_OTHER);
    }

    //
    //

    #[Route("/employee/efficiency", name:"employee_efficiency", methods:["GET"])]
    public function getEfficiencyData(Request $request, PaginatorInterface $paginator, EmployesRepository $employeeRepository): JsonResponse
    {

        $page = $request->query->getInt('page', 1);  
        $limit = 5;  

        //$employeeRepository = $this->getDoctrine()->getRepository(Employes::class);
        $queryBuilder = $employeeRepository->createQueryBuilder('e');
        
        // Pagination logic
        $pagination = $paginator->paginate(
            $queryBuilder, 
            $page, 
            $limit
        );

        // Generate the efficiency data for each employee
        $employeeData = [];
        foreach ($pagination->getItems() as $employee) {
            $efficiency = $this->efficiencyService->calculateEfficiency($employee->getId());
            $employeeData[] = [
                'employee' => $employee->getNomEmploye(),
                'efficiency' => $efficiency,
            ];
        }

        // Return paginated data
        return new JsonResponse([
            'data' => $employeeData,
            'total_pages' => ceil($pagination->getTotalItemCount() / $limit),
            'current_page' => $page,
        ]);
    }
}
