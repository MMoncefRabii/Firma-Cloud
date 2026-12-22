<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use DateTime;

use App\Service\StatisticsService;
use App\Entity\Productions;
use App\Entity\Employes;
use App\Form\ProductionsType;
use App\Form\EmployesType;
use App\Repository\ProductionsRepository;
use App\Repository\EmployesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;


#[IsGranted('ROLE_ADMIN')]
final class StatController extends AbstractController
{
    
    #[Route('/dashboard/stat', name: 'app_dashboard_stat')]
    public function stat(StatisticsService $statisticsService): Response
    {
        $productionStats = $statisticsService->getProductionStatistics();
        $productionsStats = $statisticsService->getProductionByRegion();
        $employeeStats = $statisticsService->getEmployeeAgeStatistics();
        $employeesStats = $statisticsService->getEmployeeAgeAndGenderStatistics();
        $lifeExpectancyStats = $statisticsService->getLifeExpectancyByRegionAndType();
        
        

        $dailyTemps = $statisticsService->getTemperatureStatsForCurrentMonth();
        $days = [];
        $maxTemps = [];
        $minTemps = [];

        foreach ($dailyTemps as $day => $temps) {
            $days[] = $day; // Jour du mois
            $maxTemps[] = $temps['max']; // Température maximale du jour
            $minTemps[] = $temps['min']; // Température minimale du jour
        }

        return $this->render('BackOffice/Dashboard/dashboard.html.twig', [
            'stats' => $productionStats['stats'],
            'statsByType' => $productionStats['statsByType'],
            'statsByRegion' => $productionsStats['statsByRegion'],
            'young' => $employeeStats['young'],
            'middleAged' => $employeeStats['middleAged'],
            'senior' => $employeeStats['senior'],
            'employeesStats' => $employeesStats,
            'regions' => json_encode($lifeExpectancyStats['regions']),
            'animalAges' => json_encode($lifeExpectancyStats['animalAges']),
            'plantAges' => json_encode($lifeExpectancyStats['plantAges']),

            'days' => $days,
            'maxTemps' => $maxTemps,
            'minTemps' => $minTemps,
            'currentMonth' => (new DateTime())->format('F Y'),
           
            



        ]);
    }

    #[Route('/dashboard/users', name: 'app_dashboard_users')]
    public function users(StatisticsService $statisticsService): Response
    {
        // USER STATS
        $usersPerDayAndMonth = $statisticsService->getUsersPerDayAndMonth();
        $bannedUsersCount = $statisticsService->getBannedUsersCount();
        $archivedUsersCount = $statisticsService->getArchivedUsersCount();
        $mostCommonRoles = $statisticsService->getMostCommonRoles();
        $usersOnline = $statisticsService->getOnlineUsersCount();
        $usersOffline = $statisticsService->getOfflineUsersCount();

        return $this->render('BackOffice/Dashboard/usersDashboard.html.twig', [
            'usersPerDayAndMonth' => $usersPerDayAndMonth,
            'bannedUsersCount' => $bannedUsersCount,
            'archivedUsersCount' => $archivedUsersCount,
            'mostCommonRoles' => $mostCommonRoles,
            'usersOnline' => $usersOnline,
            'usersOffline' => $usersOffline,
        ]);
    }




}
