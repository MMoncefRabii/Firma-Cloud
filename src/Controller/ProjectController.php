<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Enum\State;
use App\Entity\Collaborateur;
use App\Entity\Project;
use App\Entity\Enum\TaskType;
use App\Entity\Infrastructures;
use App\Entity\User;
use App\Repository\CollaborateurRepository;
use App\Repository\InfrastructuresRepository;
use App\Repository\ProjectRepository;
use App\Repository\TaskRepository;
use App\Service\ProjectService;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Constraints as Assert;

use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;



#[Route('/project')]
#[IsGranted('ROLE_USER')]
final class ProjectController extends AbstractController
{
    #[Route(name: 'app_project_index', methods: ['GET'])]
    public function index(ProjectRepository $projectRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('project/index.html.twig', [
            'projects' => $this->isGranted('ROLE_ADMIN')
                ? $projectRepository->findAll()
                : $projectRepository->findBy(['user' => $user]),
        ]);
    }


    #[Route("/projects-completed-over-time", name:"projects_completed_over_time")]
    public function getProjectsCompleted(EntityManagerInterface $em)
    {
        // Query to get all completed projects (assuming "completed" status)
        $criteria = ['state' => State::COMPLETE];
        if (!$this->isGranted('ROLE_ADMIN')) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }
            $criteria['user'] = $user;
        }
        $projects = $em->getRepository(Project::class)->findBy($criteria, ['endDate' => 'ASC']);

        // Prepare data for Chart.js: count projects per date
        $completionData = [];

        foreach ($projects as $project) {
            $endDate = $project->getEndDate();
            if ($endDate === null) {
                continue;
            }

            $completionDate = $endDate->format('Y-m-d');

            // Count completed projects for each date
            if (!isset($completionData[$completionDate])) {
                $completionData[$completionDate] = 0;
            }
            $completionData[$completionDate]++;
        }

        // Aggregate the data (cumulative projects completed)
        $cumulativeData = [];
        $totalCompleted = 0;
        foreach ($completionData as $date => $count) {
            $totalCompleted += $count;
            $cumulativeData[] = [
                'date' => $date,
                'completed' => $totalCompleted
            ];
        }

        return new JsonResponse($cumulativeData);
    }
    
    #[Route("/project-completion", name:"project_completion")]
    public function getProjectCompletion(EntityManagerInterface $em, ProjectService $projectService)
    {
        $criteria = [];
        if (!$this->isGranted('ROLE_ADMIN')) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }
            $criteria['user'] = $user;
        }
        $projects = $em->getRepository(Project::class)->findBy($criteria, ['endDate' => 'ASC']);

        // Prepare data for Chart.js
        $completionData = [];
        foreach ($projects as $project) {
            $endDate = $project->getEndDate();
            if ($endDate === null) {
                continue;
            }

            $completionData[] = [
                'date' => $endDate->format('Y-m-d'),
                'completion' => $projectService->calculateCompletionPercentage($project),
            ];
        }

        // Return the data as JSON
        return new JsonResponse($completionData);
    }

    #[Route('/project/{id}/progress', name: 'project_progress')]
    public function projectProgress(Project $project, TaskRepository $taskRepository): JsonResponse
    {
        $this->denyAccessUnlessGranted('OWNER', $project);
        $tasks = $taskRepository->findBy(['project' => $project]);

        $progressData = [];
        $totalTasks = count($tasks);
        if ($totalTasks === 0) {
            return new JsonResponse($progressData);
        }

        $completedCount = 0;

        foreach ($tasks as $task) {
            if ($task->getState() === State::COMPLETE)
            {
                $completedCount++;
            }

            // Store progress percentage at this task's completion time
            if ($task->getEndDate()) {
                $progressData[] = [
                    'date' => $task->getEndDate()->format('Y-m-d'),
                    'completion' => 100 - round(($completedCount / $totalTasks) * 100, 2),
                ];
            }
        }

        return new JsonResponse($progressData);
    }

   #[Route('/new', name: 'app_project_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $entityManager, LoggerInterface $logger, Security $security, InfrastructuresRepository $infrastructuresRepository): Response
{
    $user = $security->getUser();

    if (!$user instanceof User) {
        return $this->json(['error' => 'You must be logged in to create a project.'], 403);
    }

    $data = json_decode($request->getContent(), true);

    if (!is_array($data)) {
        $logger->info("data is null");
        return new JsonResponse(['error' => 'Invalid JSON data'], 400);
    }

    $collaborateurs = $this->resolveCollaborateurs($data['collaborateurIds'] ?? [], $entityManager);
    if ($collaborateurs === null) {
        return new JsonResponse(['error' => 'Invalid collaborator selection.'], Response::HTTP_BAD_REQUEST);
    }
    unset($data['collaborateurIds']);
    $infrastructureId = $data['infrastructureId'] ?? null;
    unset($data['infrastructureId']);

    // Validation constraints
    $constraints = new Assert\Collection([
        'name' => [
            new Assert\NotBlank(['message' => 'Task name cannot be blank.']),
            new Assert\Length([
                'min' => 5,
                'max' => 128,
                'minMessage' => 'Task name must be at least {{ limit }} characters long.',
                'maxMessage' => 'Task name cannot exceed {{ limit }} characters.',
            ]),
        ],
        'description' => [
            new Assert\Length([
                'max' => 1024, 
                'maxMessage' => 'Description must be at most {{ limit }} characters long.', 
            ]),
        ],
        'deadline' => [
            new Assert\NotBlank(['message' => 'Deadline is required.']),
            new Assert\Date(['message' => 'Invalid deadline date format.']), 
        ],
        'budget' => [
            new Assert\NotBlank(['message' => 'Budget cannot be empty.']),
            new Assert\Type(['type' => 'numeric', 'message' => 'Budget must be a valid number.']),
            new Assert\Positive(['message' => 'Budget must be greater than 0.']),
        ],
    ], extraFieldsMessage: 'Unexpected field: "{{ field }}"');

    $logger->info('Validating data ...');

    $validator = Validation::createValidator();
    $violations = $validator->validate($data, $constraints);

    if (count($violations) > 0) {
        $logger->info('Data contains violations');
        $errors = [];

        foreach ($violations as $violation) {
            $errors[] = $violation->getMessage();
            $logger->info($violation->getMessage());
        }

        return $this->json(['error' => $errors], Response::HTTP_BAD_REQUEST);
    }

    $infrastructure = $this->resolveInfrastructure($infrastructureId, $user, $infrastructuresRepository);
    if ($infrastructure === false) {
        return $this->json(['error' => 'Invalid infrastructure selection.'], Response::HTTP_BAD_REQUEST);
    }

    $logger->info('Data is valid');

    // Create and populate the project
    $project = new Project();
    $project->setName($data['name']);
    $project->setDescription($data['description']);
    $project->setBudget((float) $data['budget']);
    $project->setStartDate(new \DateTime());
    $project->setDeadline(new \DateTime($data['deadline']));
    $project->setState(State::PENDING);
    $project->setUser($user); // 👈 associate user here
    if (!$this->canAssignInfrastructure($infrastructure, null)) {
        return $this->json(['error' => 'This infrastructure is exclusive and is already assigned to another project.'], Response::HTTP_BAD_REQUEST);
    }
    $project->setInfrastructure($infrastructure);
    foreach ($collaborateurs as $collaborateur) {
        $project->addCollaborateur($collaborateur);
    }

    $entityManager->persist($project);
    $entityManager->flush();

    return $this->json([
        'success' => true,
        'message' => 'Project added successfully.',
    ]);
}


    #[Route('/{id}', name: 'app_project_show', methods: ['GET'])]
    public function show(Project $project): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $project);
        return $this->render('project/show.html.twig', [
            'project' => $project,
        ]);
    }

    #[Route('/{id}/edit_modal', name: 'app_project_modal_edit', methods: ['GET'])]
    public function edit_modal(Project $project, CollaborateurRepository $collaborateurRepository, InfrastructuresRepository $infrastructuresRepository): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $project);
        return $this->render('BackOffice/Activites/project_edit_modal.html.twig', [
            'project' => $project,
            'collaborateurs' => $collaborateurRepository->findBy([], ['nomCollaborateur' => 'ASC']),
            'infrastructures' => $infrastructuresRepository->findBy(['idUser' => $project->getUser()]),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_project_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Project $project, EntityManagerInterface $entityManager, LoggerInterface $logger, InfrastructuresRepository $infrastructuresRepository): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $project);
        $data = json_decode($request->getContent(), true);

        if (!is_array($data))
        {
            $logger->info("data is null");
            return new JsonResponse(['error' => 'Invalid JSON data'], 400);
        }

        $collaborateurs = null;
        if (array_key_exists('collaborateurIds', $data)) {
            $collaborateurs = $this->resolveCollaborateurs($data['collaborateurIds'], $entityManager);
            if ($collaborateurs === null) {
                return new JsonResponse(['error' => 'Invalid collaborator selection.'], Response::HTTP_BAD_REQUEST);
            }
            unset($data['collaborateurIds']);
        }
        $infrastructureWasSubmitted = array_key_exists('infrastructureId', $data);
        $infrastructureId = $data['infrastructureId'] ?? null;
        unset($data['infrastructureId']);
        
        // Validation constraints
        $constraints = new Assert\Collection([
            'name' => [
                new Assert\NotBlank(['message' => 'Task name cannot be blank.']),
                new Assert\Length([
                    'min' => 5,
                    'max' => 128,
                    'minMessage' => 'Task name must be at least {{ limit }} characters long.',
                    'maxMessage' => 'Task name cannot exceed {{ limit }} characters.',
                ]),
            ],
            'description' => [
                new Assert\Length([
                    'max' => 1024, 
                    'maxMessage' => 'Description must be at most {{ limit }} characters long.', 
                ]),
            ],
            'deadline' => [
                new Assert\NotBlank(['message' => 'deadline is required.']),
                new Assert\Date(['message' => 'Invalid deadline date format.']), 
            ],
            'budget' => [
                new Assert\NotBlank(['message' => 'Budget cannot be empty.']),
                new Assert\Type(['type' => 'numeric', 'message' => 'Budget must be a valid number.']),
                new Assert\Positive(['message' => 'Budget must be greater than 0.']),
            ],
        ], extraFieldsMessage: 'Unexpected field: "{{ field }}"');

        $logger->info('Validating data ...');
        // Validate the data
        $validator = Validation::createValidator();
        $violations = $validator->validate($data, $constraints);
        
        if (count($violations) > 0) {
            $logger->info('Data contains violations');
            // Handle validation errors
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = $violation->getMessage();
                $logger->info($violation->getMessage());
            }
            $this->addFlash('error', implode(', ', $errors));
            
            return $this->json(['error' => 'Invalid data'], Response::HTTP_BAD_REQUEST);
        } 

        $infrastructure = null;
        if ($infrastructureWasSubmitted) {
            $infrastructure = $this->resolveInfrastructure($infrastructureId, $project->getUser(), $infrastructuresRepository);
            if ($infrastructure === false) {
                return $this->json(['error' => 'Invalid infrastructure selection.'], Response::HTTP_BAD_REQUEST);
            }
            if (!$this->canAssignInfrastructure($infrastructure, $project)) {
                return $this->json(['error' => 'This infrastructure is exclusive and is already assigned to another project.'], Response::HTTP_BAD_REQUEST);
            }
            if ($infrastructure === null && $this->hasMaintenanceTasks($project)) {
                return $this->json(['error' => 'A project with maintenance tasks must keep an infrastructure selected.'], Response::HTTP_BAD_REQUEST);
            }
        }
        
        if ($request->isMethod('POST')) {
            $logger->info('Data is valid');
            $project->setName($data['name']);
            $project->setDescription($data['description']);
            $project->setBudget((float) $data['budget']);
            $project->setDeadline(new DateTime($data['deadline']));
            if ($infrastructureWasSubmitted) {
                $project->setInfrastructure($infrastructure);
            }
            if ($collaborateurs !== null) {
                foreach ($project->getCollaborateurs()->toArray() as $existingCollaborateur) {
                    $project->removeCollaborateur($existingCollaborateur);
                }
                foreach ($collaborateurs as $collaborateur) {
                    $project->addCollaborateur($collaborateur);
                }
            }

            $entityManager->flush();

            return $this->json([
                'success' => true,
                'message' => 'Project updated successfully.',
            ]);
        }

        return $this->json([
            'success' => false,
            'message' => 'Problem updating project.',
        ]);
    }

    #[Route('/{id}/delete_modal', name: 'app_project_delete_modal', methods: ['GET'])]
    public function delete_modal(Project $project, LoggerInterface $logger): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $project);
        $logger->info("getting delete modal ...");

        return $this->render('BackOffice/Activites/project_delete_modal.html.twig', [
            'project' => $project,
        ]);
    }

    #[Route('/{id}', name: 'app_project_delete', methods: ['POST'])]
    public function delete(Request $request, Project $project, EntityManagerInterface $entityManager, LoggerInterface $logger): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $project);
        if ($this->isCsrfTokenValid('delete'.$project->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($project);
            $entityManager->flush();

            $logger->info("project removed ...");
            
            return $this->json([
                'success' => true,
                'message' => 'Project deleted successfully.',
            ]);
        }

        $logger->info("problem with token ...");

        return $this->json([
            'success' => false,
            'message' => 'Problem occured while deleting project.',
        ]);
    }

    /**
     * @return list<Collaborateur>|null
     */
    private function resolveCollaborateurs(mixed $collaborateurIds, EntityManagerInterface $entityManager): ?array
    {
        if (!is_array($collaborateurIds)) {
            return null;
        }

        $ids = [];
        foreach ($collaborateurIds as $id) {
            if ((!is_int($id) && !is_string($id)) || !ctype_digit((string) $id) || (int) $id < 1) {
                return null;
            }
            $ids[] = (int) $id;
        }

        $ids = array_values(array_unique($ids));
        if ($ids === []) {
            return [];
        }

        $collaborateurs = $entityManager->getRepository(Collaborateur::class)->findBy(['id' => $ids]);

        return count($collaborateurs) === count($ids) ? $collaborateurs : null;
    }

    private function resolveInfrastructure(mixed $infrastructureId, ?User $user, InfrastructuresRepository $repository): Infrastructures|false|null
    {
        if ($infrastructureId === null || $infrastructureId === '') {
            return null;
        }

        if ($user === null || (!is_int($infrastructureId) && !is_string($infrastructureId)) || !ctype_digit((string) $infrastructureId) || (int) $infrastructureId < 1) {
            return false;
        }

        return $repository->findOneBy(['id' => (int) $infrastructureId, 'idUser' => $user]) ?: false;
    }

    private function canAssignInfrastructure(?Infrastructures $infrastructure, ?Project $project): bool
    {
        if ($infrastructure === null || $infrastructure->isReusable()) {
            return true;
        }

        foreach ($infrastructure->getProjects() as $assignedProject) {
            if ($assignedProject !== $project) {
                return false;
            }
        }

        return true;
    }

    private function hasMaintenanceTasks(Project $project): bool
    {
        foreach ($project->getTasks() as $task) {
            if ($task->getType() === TaskType::MAINTENANCE) {
                return true;
            }
        }

        return false;
    }
}
