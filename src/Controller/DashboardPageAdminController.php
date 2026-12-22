<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

//
use App\Repository\TaskRepository;
use App\Repository\EmployesRepository;
use App\Repository\ProjectRepository;
//

#[IsGranted('ROLE_ADMIN')]
final class DashboardPageAdminController extends AbstractController
{
    #[Route('/dashboardAdmin', name: 'DashboardAdminPage')]
    public function index(): Response
    {
        return $this->render('basebackofficeAdmin.html.twig', [
            'controller_name' => 'DashboardPageAdminController',
        ]);
    }

    #[Route('/dashboardAdmin/activity', name: 'ActivityAdminDashboardPage')]
    public function activityDashboard(TaskRepository $taskRepository, ProjectRepository $projectRepository, EmployesRepository $employesRepository): Response
    {
        return $this->render('BackOffice/Dashboard/activityDashboard.html.twig', 
        [
            'employees'       => $employesRepository->findAll(),
            'projects'        => $projectRepository->findAll(),
            'controller_name' => 'ActivityDashboardPageController',
        ]);
    }

    # Collaborateurs #
    #[Route('/investisseurs', name: 'InvestisseursPage')]
    public function InvestisseursPage(): Response
    {
        return $this->render('BackOffice/Collaborateurs/investisseurs.html.twig', [
            'controller_name' => 'DashboardPageAdminController',
        ]);
    }

        #[Route('/agents', name: 'AgentsPage')]
        public function AgentsPage(): Response
        {
            return $this->render('BackOffice/Collaborateurs/agents.html.twig', [
                'controller_name' => 'DashboardPageAdminController',
            ]);
        }

    #[Route('/agents', name: 'ExpertsPage')]
    public function ExpertsPage(): Response
    {
        return $this->render('BackOffice/Collaborateurs/experts.html.twig', [
            'controller_name' => 'DashboardPageAdminController',
        ]);
    }

}
