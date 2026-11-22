<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use App\Entity\Project;

use App\Repository\TaskRepository;
use App\Repository\EmployesRepository;
use App\Repository\ProjectRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Mapping\Id;

final class ActivityController extends AbstractController
{
   #[Route('/activity', name: 'app_activity')]
public function index(ProjectRepository $projectRepository): Response
{
    $user = $this->getUser();

    if (!$user) {
        throw $this->createAccessDeniedException('You must be logged in to view your activities.');
    }

    $projects = $projectRepository->findBy(['user' => $user]); // simpler and proven working

    return $this->render('BackOffice/Activites/projects.html.twig', [
        'controller_name' => 'ActivityController',
        'projects'        => $projects,
    ]);
}


    #[Route('/activity/all', name: 'show_all_activity')]
    public function show_all(ProjectRepository $projectRepository): Response
    {
        return $this->render('BackOffice/Activites/all_tasks.html.twig', [
            'controller_name' => 'ActivityController',
            'projects'        => $projectRepository->findAll()
        ]);
    }


    #[Route('/activity/project/{id}', name: 'app_activity_project')]
    public function project_index(TaskRepository $taskRepository, ProjectRepository $projectRepository, EmployesRepository $employesRepository, Project $project): Response
    {
        $tasks = $taskRepository->findByProjectId($project->getId());

        return $this->render('BackOffice/Activites/index.html.twig', [
            'controller_name' => 'ActivityTaskController',
            'current_project' => $project,
            'employees'       => $employesRepository->findAll(),
            'tasks'           => $tasks,
            'projects'        => $projectRepository->findAll(),
        ]);
    }

}
