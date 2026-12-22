<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use App\Entity\Project;
use App\Entity\User;

use App\Repository\TaskRepository;
use App\Repository\EmployesRepository;
use App\Repository\ProjectRepository;
use App\Repository\CollaborateurRepository;
use App\Repository\InfrastructuresRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Id;

#[IsGranted('ROLE_USER')]
final class ActivityController extends AbstractController
{
   #[Route('/activity', name: 'app_activity')]
public function index(ProjectRepository $projectRepository, CollaborateurRepository $collaborateurRepository, InfrastructuresRepository $infrastructuresRepository): Response
{
    $user = $this->getUser();

    if (!$user) {
        throw $this->createAccessDeniedException('You must be logged in to view your activities.');
    }

    $projects = $projectRepository->findBy(['user' => $user]); // simpler and proven working

    return $this->render('BackOffice/Activites/projects.html.twig', [
        'controller_name' => 'ActivityController',
        'projects'        => $projects,
        'collaborateurs'  => $collaborateurRepository->findBy([], ['nomCollaborateur' => 'ASC']),
        'infrastructures' => $infrastructuresRepository->findBy(['idUser' => $user]),
    ]);
}


    #[Route('/activity/all', name: 'show_all_activity')]
    public function show_all(ProjectRepository $projectRepository): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('BackOffice/Activites/all_tasks.html.twig', [
            'controller_name' => 'ActivityController',
            'projects'        => $this->isGranted('ROLE_ADMIN')
                ? $projectRepository->findAll()
                : $projectRepository->findBy(['user' => $user]),
        ]);
    }


    #[Route('/activity/project/{id}', name: 'app_activity_project')]
    public function project_index(TaskRepository $taskRepository, ProjectRepository $projectRepository, EmployesRepository $employesRepository, Project $project): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $project);
        $user = $this->getUser();
        $tasks = $taskRepository->findByProjectId($project->getId());

        return $this->render('BackOffice/Activites/index.html.twig', [
            'controller_name' => 'ActivityTaskController',
            'current_project' => $project,
            'employees'       => $this->isGranted('ROLE_ADMIN')
                ? $employesRepository->findAll()
                : $employesRepository->findBy(['idUser' => $user]),
            'tasks'           => $tasks,
            'projects'        => $this->isGranted('ROLE_ADMIN')
                ? $projectRepository->findAll()
                : $projectRepository->findBy(['user' => $user]),
        ]);
    }

}
