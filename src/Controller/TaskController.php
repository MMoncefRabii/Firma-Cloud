<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Project;
use App\Entity\Task;
use App\Entity\User;
use App\Entity\Enum\Priority;
use App\Entity\Enum\State;
use App\Entity\Enum\TaskType;
use App\Repository\TaskRepository;
use Doctrine\ORM\EntityManagerInterface;
use phpDocumentor\Reflection\Types\Integer;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


use App\Repository\EmployesRepository;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManager;
use Symfony\Component\Validator\Validation;
use Symfony\Component\Validator\Constraints as Assert;

use App\Service\ProjectService;

use Symfony\Component\HttpFoundation\JsonResponse;

use Psr\Log\LoggerInterface;

#[Route('/task')]
#[IsGranted('ROLE_USER')]
final class TaskController extends AbstractController
{

    private $projectService;

    // Inject ProjectService into the controller
    public function __construct(ProjectService $projectService)
    {
        $this->projectService = $projectService;
    }


    #[Route(name: 'app_task_index', methods: ['GET'])]
    public function index(TaskRepository $taskRepository): Response
    {
        return $this->render('task/index.html.twig', [
            'tasks' => $this->findOwnedTasks($taskRepository),
        ]);
    }

    #[Route("/tasks-completed-over-time", name:"tasks_completed_over_time")]
    public function getTasksCompleted(EntityManagerInterface $em): JsonResponse
    {

        $tasks = $this->findOwnedTasks($em->getRepository(Task::class), State::COMPLETE);


        $completionData = [];
        foreach ($tasks as $task) {

            $completionDate = $task->getEndDate()->format('Y-m-d');

            if (!isset($completionData[$completionDate])) {
                $completionData[$completionDate] = 0;
            }
            $completionData[$completionDate]++;
        }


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



    // ============================================== //
    // *TODO* Add hidden input for current project id //
    // ============================================== //
    #[Route('/new', name: 'app_task_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, LoggerInterface $logger, EmployesRepository $employeeRepository): Response
    {
        if (!($this->getUser() instanceof User)) {
            throw $this->createAccessDeniedException('You must be logged in to create a task.');
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON data'], Response::HTTP_BAD_REQUEST);
        }

        $data['project_id'] = filter_var($data['project_id'] ?? null, FILTER_VALIDATE_INT);
        if ($data['project_id'] === false || !$this->normalizeEmployeeIds($data)) {
            return $this->json(['error' => 'Invalid project or employee selection.'], Response::HTTP_BAD_REQUEST);
        }
        $this->normalizeHourValues($data);

        $constraints = new Assert\Collection([
            'project_id' => [
                new Assert\NotBlank(['message' => 'ID cannot be blank.']),
                new Assert\Type(['type' => 'integer', 'message' => 'ID must be an integer.']),
                new Assert\Positive(['message' => 'ID must be a positive number.']),
            ],
            'name' => [
                new Assert\NotBlank(['message' => 'Task name cannot be blank.']),
                new Assert\Length([
                    'min' => 5,
                    'max' => 128,
                    'minMessage' => 'Task name must be at least {{ limit }} characters long.',
                    'maxMessage' => 'Task name cannot exceed {{ limit }} characters.',
                ]),
            ],
            'description' => new Assert\Optional([
                new Assert\Length(['max' => 1024, 'maxMessage' => 'Description must be at most {{ limit }} characters long.']),
            ]),
            'priority' => new Assert\Range(['min' => 0, 'max' => 2, 'notInRangeMessage' => 'Invalid priority code ({{ value }}).']),
            'type' => new Assert\Range(['min' => 0, 'max' => 2, 'notInRangeMessage' => 'Invalid type code ({{ value }}).']),
            'employees' => new Assert\Type(['type' => 'array', 'message' => 'Employees must be provided as a list.']),
            'estimatedHours' => new Assert\Optional([
                new Assert\Type(['type' => ['integer', 'float', 'null']]),
                new Assert\GreaterThanOrEqual(0),
            ]),
            'actualHours' => new Assert\Optional([
                new Assert\Type(['type' => ['integer', 'float', 'null']]),
                new Assert\GreaterThanOrEqual(0),
            ]),
        ], extraFieldsMessage: 'Unexpected field: "{{ field }}"');

        $violations = Validation::createValidator()->validate($data, $constraints);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = $violation->getMessage();
                $logger->info($violation->getMessage());
            }

            return $this->json(['error' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $project = $entityManager->getRepository(Project::class)->find((int) $data['project_id']);
        if (!$project) {
            throw $this->createNotFoundException('Project not found.');
        }
        $this->denyAccessUnlessGranted('OWNER', $project);

        $employees = $this->resolveEmployees($data['employees'], $employeeRepository);
        if ($employees === null) {
            return $this->json(['error' => 'One or more selected employees do not exist.'], Response::HTTP_BAD_REQUEST);
        }
        foreach ($employees as $employee) {
            $this->denyAccessUnlessGranted('OWNER', $employee);
        }

        $type = TaskType::fromInt((int) $data['type']);
        $requirementError = $this->validateMaintenanceTask($type, $project, $employees);
        if ($requirementError !== null) {
            return $this->json(['error' => $requirementError], Response::HTTP_BAD_REQUEST);
        }

        $task = new Task();
        $task->setName($data['name']);
        $task->setDescription($data['description'] ?? null);
        $task->setPriority(Priority::fromInt((int) $data['priority']));
        $task->setType($type);
        $task->setState(State::PENDING);
        $task->setEstimatedHours($data['estimatedHours'] ?? null);
        $task->setActualHours($data['actualHours'] ?? null);
        $task->setProject($project);
        foreach ($employees as $employee) {
            $task->addEmployee($employee);
        }

        $entityManager->persist($task);
        $entityManager->flush();

        return $this->json(['success' => true, 'message' => 'Task added.']);
    }


    // SET TASK STATE
    // =======================================================
    #[Route('/set_state/{id}', name: 'set_task_state', methods: ['POST'])]
    public function set_task_state(Task $task, Request $request, EntityManagerInterface $entityManager, LoggerInterface $logger): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $task);
        $data = json_decode($request->getContent(), true);

        // Validation constraints
        $constraints = new Assert\Collection([
            'state' => [
                new Assert\NotNull(['message' => 'No State Given.']),
                new Assert\Range([
                    'min' => 0,
                    'max' => 2,
                    'notInRangeMessage' => 'Invalid type code ({{ value }}).',
                ]),
            ],
        ], extraFieldsMessage: 'Unexpected field: "{{ field }}"');

        $logger->info('Validating data ...');

        // Validate the data
        $validator  = Validation::createValidator();
        $violations = $validator->validate($data, $constraints);
        
        if (count($violations) > 0) 
        {
            $logger->info('Data contains violations');
            // Handle validation errors
            $errors = [];
            foreach ($violations as $violation) 
            {
                $errors[] =   $violation->getMessage();
                $logger->info($violation->getMessage());
            }

            $this->addFlash('error', implode(', ', $errors));
            
            return $this->json(['error' => 'Invalid data'], Response::HTTP_BAD_REQUEST);
        } 
        
        else 
        {
            $logger->info('Data is valid');
            $logger->info("task state");
            $logger->info($data['state']);

            $this->projectService->checkAndUpdateProjectState($task->getProject());

            $logger->info("Project Updated");

           

            // Process valid data
            if ($request->isMethod('POST')) 
            {
                $task->setState(State::fromInt((int) $data['state']));

                if((int) $data['state'] == 2) 
                {
                    $task->setEndDate(new \DateTime());
                }
        
                $entityManager->flush();

                $completion = $this->projectService->calculateCompletionPercentage($task->getProject());

                if($completion >= 100)
                {
                    $task->getProject()->setState(State::COMPLETE);
                }

                $projectState = $task->getProject()->getState();

                $projectDone = $projectState === State::COMPLETE ? (true) : (false);

                $logger->info($completion);

                return $this->json([
                    'success'     => true,
                    'message'     => 'Task updated successfully.',
                    'projectDone' => $projectDone,
                    'completion'  => $completion,
                ]);
            }

            
        }

        return $this->json([
            'success' => false,
            'message' => 'Problem changing task state.',
        ]);

    }


    #[Route('/{id}', name: 'app_task_show', methods: ['GET'])]
    public function show(Task $task): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $task);
        return $this->render('task/show.html.twig', [
            'task' => $task,
        ]);
    }

    /* TODO -- Seperate function for validation
    public function validate_task_data(array $data): ConstraintViolationListInterface
    {
        

        return $violations;

        
    }
    */

    #[Route('/{id}/edit_modal', name: 'app_task_edit_modal', methods: ['GET'])]
    public function edit_modal(Task $task, EmployesRepository $employesRepository): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $task);
        $user = $this->getUser();
        return $this->render('BackOffice/Activites/task_edit_modal.html.twig', [
            'task' => $task,
            'employees' => $this->isGranted('ROLE_ADMIN')
                ? $employesRepository->findAll()
                : $employesRepository->findBy(['idUser' => $user]),
        ]);
    }

    #[Route('/{id}/edit', name: 'app_task_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Task $task, EntityManagerInterface $entityManager, LoggerInterface $logger, EmployesRepository $employeeRepository): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $task);

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON data'], Response::HTTP_BAD_REQUEST);
        }
        if (!$this->normalizeEmployeeIds($data)) {
            return $this->json(['error' => 'Invalid employee selection.'], Response::HTTP_BAD_REQUEST);
        }
        $this->normalizeHourValues($data);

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
            'description' => new Assert\Optional([
                new Assert\Length(['max' => 1024, 'maxMessage' => 'Description must be at most {{ limit }} characters long.']),
            ]),
            'priority' => new Assert\Range(['min' => 0, 'max' => 2, 'notInRangeMessage' => 'Invalid priority code ({{ value }}).']),
            'type' => new Assert\Range(['min' => 0, 'max' => 2, 'notInRangeMessage' => 'Invalid type code ({{ value }}).']),
            'employees' => new Assert\Type(['type' => 'array', 'message' => 'Employees must be provided as a list.']),
            'estimatedHours' => new Assert\Optional([
                new Assert\Type(['type' => ['integer', 'float', 'null']]),
                new Assert\GreaterThanOrEqual(0),
            ]),
            'actualHours' => new Assert\Optional([
                new Assert\Type(['type' => ['integer', 'float', 'null']]),
                new Assert\GreaterThanOrEqual(0),
            ]),
        ], extraFieldsMessage: 'Unexpected field: "{{ field }}"');

        $violations = Validation::createValidator()->validate($data, $constraints);
        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = $violation->getMessage();
                $logger->info($violation->getMessage());
            }

            return $this->json(['error' => $errors], Response::HTTP_BAD_REQUEST);
        }

        $employees = $this->resolveEmployees($data['employees'], $employeeRepository);
        if ($employees === null) {
            return $this->json(['error' => 'One or more selected employees do not exist.'], Response::HTTP_BAD_REQUEST);
        }
        foreach ($employees as $employee) {
            $this->denyAccessUnlessGranted('OWNER', $employee);
        }

        $type = TaskType::fromInt((int) $data['type']);
        $project = $task->getProject();
        if ($project === null) {
            throw new \LogicException('A persisted task must belong to a project.');
        }
        $requirementError = $this->validateMaintenanceTask($type, $project, $employees);
        if ($requirementError !== null) {
            return $this->json(['error' => $requirementError], Response::HTTP_BAD_REQUEST);
        }

        $task->setName($data['name']);
        $task->setDescription($data['description'] ?? null);
        $task->setPriority(Priority::fromInt((int) $data['priority']));
        $task->setType($type);
        if (array_key_exists('estimatedHours', $data)) {
            $task->setEstimatedHours($data['estimatedHours']);
        }
        if (array_key_exists('actualHours', $data)) {
            $task->setActualHours($data['actualHours']);
        }
        $task->clearEmployees();
        foreach ($employees as $employee) {
            $task->addEmployee($employee);
        }

        $entityManager->flush();

        return $this->json(['success' => true, 'message' => 'Task updated successfully.']);
    }

    #[Route('/{id}/delete_modal', name: 'app_task_modal_delete', methods: ['GET'])]
    public function delete_modal(Task $task, LoggerInterface $logger): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $task);
        $logger->info("getting delete modal ...");
        return $this->render('BackOffice/Activites/task_delete_modal.html.twig', [
            'task' => $task,
        ]);

    }
    
    #[Route('/{id}', name: 'app_task_delete', methods: ["POST"])]
    public function delete(Request $request, Task $task, EntityManagerInterface $entityManager, LoggerInterface $logger): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $task);
        $logger->info("deleting task ...");
        
        if ($this->isCsrfTokenValid('delete'.$task->getId(), $request->getPayload()->getString('_token'))) 
        {
            $logger->info("csrf_valid");
            $logger->info("removing task ...");
            
            $entityManager->remove($task);
            $entityManager->flush();
            
            $logger->info("task removed ...");
            
            return $this->json([
                'success' => true,
                'message' => 'Task deleted successfully.',
            ]);
        }
        
        $logger->info("problem with token ...");

        return $this->json([
            'success' => false,
            'message' => 'Problem occured while deleting task.',
        ]);

        
    }

    /**
     * Accept the legacy single "employee" field while normalizing multi-select requests.
     *
     * @param array<string, mixed> $data
     */
    private function normalizeEmployeeIds(array &$data): bool
    {
        if (!array_key_exists('employees', $data) && array_key_exists('employee', $data)) {
            $data['employees'] = $data['employee'] === null || $data['employee'] === '' ? [] : [$data['employee']];
        }
        unset($data['employee']);

        $employeeIds = $data['employees'] ?? [];
        if (!is_array($employeeIds)) {
            return false;
        }

        $normalizedIds = [];
        foreach ($employeeIds as $employeeId) {
            if ((!is_int($employeeId) && !is_string($employeeId)) || !ctype_digit((string) $employeeId) || (int) $employeeId < 1) {
                return false;
            }
            $normalizedIds[] = (int) $employeeId;
        }

        $data['employees'] = array_values(array_unique($normalizedIds));

        return true;
    }

    /**
     * @param list<int> $employeeIds
     * @return list<\App\Entity\Employes>|null
     */
    private function resolveEmployees(array $employeeIds, EmployesRepository $employeeRepository): ?array
    {
        if ($employeeIds === []) {
            return [];
        }

        $employees = $employeeRepository->findBy(['id' => $employeeIds]);

        return count($employees) === count($employeeIds) ? $employees : null;
    }

    /**
     * @param list<\App\Entity\Employes> $employees
     */
    private function validateMaintenanceTask(TaskType $type, Project $project, array $employees): ?string
    {
        if ($type !== TaskType::MAINTENANCE) {
            return null;
        }
        if ($project->getInfrastructure() === null) {
            return 'Select an infrastructure for this project before creating a maintenance task.';
        }
        if ($employees === []) {
            return 'Assign at least one employee to a maintenance task.';
        }

        return null;
    }

    /**
     * @return list<Task>
     */
    private function findOwnedTasks(TaskRepository $taskRepository, ?State $state = null): array
    {
        $queryBuilder = $taskRepository->createQueryBuilder('task')
            ->leftJoin('task.project', 'project')
            ->orderBy('task.endDate', 'ASC');

        if (!$this->isGranted('ROLE_ADMIN')) {
            $user = $this->getUser();
            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }
            $queryBuilder->andWhere('project.user = :user')->setParameter('user', $user);
        }

        if ($state !== null) {
            $queryBuilder->andWhere('task.state = :state')->setParameter('state', $state);
        }

        return $queryBuilder->getQuery()->getResult();
    }

    private function normalizeHourValues(array &$data): void
    {
        foreach (['estimatedHours', 'actualHours'] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            if ($data[$field] === '') {
                $data[$field] = null;
            } elseif (is_numeric($data[$field])) {
                $data[$field] = (float) $data[$field];
            }
        }
    }
}
