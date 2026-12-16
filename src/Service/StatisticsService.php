<?php

namespace App\Service;

use App\Entity\Enum\AccountStatus;
use DateTime;
use App\Service\WeatherService;
use App\Repository\UserRepository;

use App\Repository\EmployesRepository;
use App\Repository\RessourcesRepository;
use App\Repository\ProductionsRepository;

class StatisticsService
{
    private $productionRepository;
    private $employesRepository;
    private $resourceRepository;
    private $weatherService;
    private $userRepository;

    public function __construct(
        ProductionsRepository $productionRepository,
        EmployesRepository $employesRepository,
        RessourcesRepository $resourceRepository,
        WeatherService $weatherService,
        UserRepository $userRepository
    ) {
        $this->productionRepository = $productionRepository;
        $this->employesRepository = $employesRepository;
        $this->resourceRepository = $resourceRepository;
        $this->weatherService = $weatherService;
        $this->userRepository = $userRepository;
    }

    public function getProductionStatistics(): array
    {
        $productions = $this->productionRepository->findAll();
        $statsByCategorie = [];
        $statsByType = [];

        foreach ($productions as $production) {
            $date = $production->getDateProduction()->format('Y-m-d');
            $year = $production->getDateProduction()->format('Y');
            $type = $production->getRessource()->getTypeRessource();
            $quantite = $production->getQuantiteProduction();
            $typeProduction = $production->getTypeProduction();

            if (!isset($statsByCategorie[$date])) {
                $statsByCategorie[$date] = ['animale' => 0, 'vegetale' => 0];
            }
            if (!isset($statsByType[$year])) {
                $statsByType[$year] = ['dattes' => 0, 'olives' => 0, 'blés' => 0];
            }

            if ($type === 'Animale') {
                $statsByCategorie[$date]['animale'] += $quantite;
            } else {
                $statsByCategorie[$date]['vegetale'] += $quantite;
            }

            if (isset($statsByType[$year][$typeProduction])) {
                $statsByType[$year][$typeProduction] += $quantite;
            }
        }

        return [
            'stats' => json_encode($statsByCategorie),
            'statsByType' => json_encode($statsByType),
        ];
    }

    public function getProductionByRegion(): array
    {
        $dateLimite = new \DateTime('-12 months'); // Prend les 12 derniers mois
        $productions = $this->productionRepository->findByDateAfter($dateLimite);

        $statsByRegion = [];

        foreach ($productions as $production) {
            $region = $production->getRessource()->getRegionRessource();
            $type = $production->getRessource()->getTypeRessource();
            $quantite = $production->getQuantiteProduction();
            $mois = $production->getDateProduction()->format('M-Y'); // Format Mois-Année

            if (!isset($statsByRegion[$region])) {
                $statsByRegion[$region] = [];
            }
            if (!isset($statsByRegion[$region][$mois])) {
                $statsByRegion[$region][$mois] = ['Animale' => 0, 'Végétale' => 0];
            }

            $statsByRegion[$region][$mois][$type] += $quantite;
        }

        return [
            'statsByRegion' => json_encode($statsByRegion)
        ];
    }


    public function getEmployeeAgeStatistics(): array
    {
        $employes = $this->employesRepository->findAll();
        $young = 0;
        $middleAged = 0;
        $senior = 0;
        $now = new \DateTime();

        foreach ($employes as $employe) {
            if ($employe->getDateNaissanceEmploye()) {
                $age = $employe->getDateNaissanceEmploye()->diff($now)->y;

                if ($age >= 18 && $age <= 30) {
                    $young++;
                } elseif ($age >= 31 && $age <= 50) {
                    $middleAged++;
                } elseif ($age >= 51) {
                    $senior++;
                }
            }
        }

        return [
            'young' => $young,
            'middleAged' => $middleAged,
            'senior' => $senior,
        ];
    }

    public function getEmployeeAgeAndGenderStatistics(): array
    {
        $employes = $this->employesRepository->findAll();
        $now = new \DateTime();

        // Initialisation des catégories d'âge avec les comptes hommes/femmes
        $categories = [
            '18-22'  => ['hommes' => 0, 'femmes' => 0],
            '23-27'  => ['hommes' => 0, 'femmes' => 0],
            '28-32'  => ['hommes' => 0, 'femmes' => 0],
            '33-37'  => ['hommes' => 0, 'femmes' => 0],
            '38-42'  => ['hommes' => 0, 'femmes' => 0],
            '43-47'  => ['hommes' => 0, 'femmes' => 0],
            '48-52'  => ['hommes' => 0, 'femmes' => 0],
            '53-57'  => ['hommes' => 0, 'femmes' => 0],
            '58-62'  => ['hommes' => 0, 'femmes' => 0],
            '63+'    => ['hommes' => 0, 'femmes' => 0],
        ];

        foreach ($employes as $employe) {
            if ($employe->getDateNaissanceEmploye()) {
                $age = $employe->getDateNaissanceEmploye()->diff($now)->y;
                $sexe = $employe->getSexeEmploye();

                if ($age >= 18 && $age <= 22) {
                    $categorie = '18-22';
                } elseif ($age >= 23  && $age <= 27) {
                    $categorie = '23-27';
                } elseif ($age >= 28 && $age <= 32) {
                    $categorie = '28-32';
                } elseif ($age >= 33 && $age <= 37) {
                    $categorie = '33-37';
                } elseif ($age >= 38 && $age <= 42) {
                    $categorie = '38-42';
                } elseif ($age >= 43 && $age <= 47) {
                    $categorie = '43-47';
                } elseif ($age >= 48 && $age <= 52) {
                    $categorie = '48-52';
                } elseif ($age >= 53 && $age <= 57) {
                    $categorie = '53-57';
                } elseif ($age >= 58 && $age <= 62) {
                    $categorie = '58-62';
                } else {
                    $categorie = '63+';
                }

                // Vérifier le sexe et incrémenter le bon compteur
                if ($sexe === 'Homme') {
                    $categories[$categorie]['hommes']++;
                } elseif ($sexe === 'Femme') {
                    $categories[$categorie]['femmes']++;
                }
            }
        }

        return $categories;
    }

    public function getLifeExpectancyByRegionAndType(): array
    {
        $resources = $this->resourceRepository->findAll();
        $stats = [];

        foreach ($resources as $resource) {
            $region = $resource->getRegionRessource();
            $type = $resource->getTypeRessource();
            $age = $resource->getAgeRessource();

            if (!isset($stats[$region])) {
                $stats[$region] = ['Animale' => ['sum' => 0, 'count' => 0], 'Végétale' => ['sum' => 0, 'count' => 0]];
            }

            if (isset($stats[$region][$type])) {
                $stats[$region][$type]['sum'] += $age;
                $stats[$region][$type]['count']++;
            }
        }

        $regions = [];
        $animalAges = [];
        $plantAges = [];

        foreach ($stats as $region => $types) {
            $regions[] = $region;
            $animalAges[] = $types['Animale']['count'] > 0 ? $types['Animale']['sum'] / $types['Animale']['count'] : 0;
            $plantAges[] = $types['Végétale']['count'] > 0 ? $types['Végétale']['sum'] / $types['Végétale']['count'] : 0;
        }

        return [
            'regions' => $regions,
            'animalAges' => $animalAges,
            'plantAges' => $plantAges
        ];
    }

    public function getTemperatureStatsForCurrentMonth(): array
    {
        $cities = ['Tunis', 'Sfax', 'Sousse'];
        $dailyTemps = [];

        // Récupérer le mois et l'année actuels
        $currentDate = new DateTime();
        $currentYear = $currentDate->format('Y');
        $currentMonth = $currentDate->format('m');

        // Récupérer le nombre de jours dans le mois actuel
        $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $currentMonth, $currentYear);

        for ($day = 1; $day <= $daysInMonth; $day++) {
            $formattedDate = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $day);
            $dailyMaxTemps = [];
            $dailyMinTemps = [];

            foreach ($cities as $city) {
                try {
                    // Récupérer les données météorologiques pour la date et la ville
                    $weatherData = $this->weatherService->getHistoricalWeather($city, $formattedDate);

                    // Extraire la température maximale et minimale
                    $dailyMaxTemps[] = $weatherData['forecast']['forecastday'][0]['day']['maxtemp_c'];
                    $dailyMinTemps[] = $weatherData['forecast']['forecastday'][0]['day']['mintemp_c'];
                } catch (\Exception $e) {
                    continue; // Ignorer les erreurs (dates sans données)
                }
            }

            // Si des données sont disponibles, enregistrer les températures pour ce jour
            if (!empty($dailyMaxTemps)) {
                $dailyTemps[$day] = [
                    'max' => max($dailyMaxTemps), // Température maximale du jour
                    'min' => min($dailyMinTemps), // Température minimale du jour
                ];
            }
        }

        return $dailyTemps;
    }


    // USERS STATS

    public function getUsersPerDayAndMonth(): array
    {
        $users = $this->userRepository->findAll();
        $statsByDay = [];
        $statsByMonth = [];

        foreach ($users as $user) {
            $registrationDate = $user->getUserDateBorn();
            if ($registrationDate) {
                $day = $registrationDate->format('Y-m-d');
                $month = $registrationDate->format('Y-m');

                if (!isset($statsByDay[$day])) {
                    $statsByDay[$day] = 0;
                }
                if (!isset($statsByMonth[$month])) {
                    $statsByMonth[$month] = 0;
                }

                $statsByDay[$day]++;
                $statsByMonth[$month]++;
            }
        }

        return [
            'usersPerDay' => $statsByDay,
            'usersPerMonth' => $statsByMonth,
        ];
    }

    public function getBannedUsersCount(): int
    {
        return $this->userRepository->count(['accountStatus' => AccountStatus::BANNED]);
    }
    public function getOnlineUsersCount(): int
    {
        return $this->userRepository->countByOnlineStatus(true);
    }
    public function getOfflineUsersCount(): int
    {
        return $this->userRepository->countByOnlineStatus(false);
    }

    public function getArchivedUsersCount(): int
    {
        return $this->userRepository->count(['accountStatus' => AccountStatus::ARCHIVED]);
    }

    public function getMostCommonRoles(): array
    {
        $users = $this->userRepository->findAll();
        $roleCounts = [];

        foreach ($users as $user) {
            $roles = $user->getRoles();
            foreach ($roles as $role) {
                if (!isset($roleCounts[$role])) {
                    $roleCounts[$role] = 0;
                }
                $roleCounts[$role]++;
            }
        }

        arsort($roleCounts); // Ordenar por cantidad de roles

        return $roleCounts;
    }
}
