<?php

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use App\Entity\Task;
use App\Entity\Project;
use App\Entity\User;
use App\Entity\Employes;
use App\Entity\Infrastructures;
use App\Entity\Enum\Priority;
use App\Entity\Enum\State;
use App\Entity\Enum\TaskType;
use DateTime;
use Faker\Factory;

use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class TaskFixtures extends Fixture
{
    private UserPasswordHasherInterface $passwordHasher;

    public function __construct(UserPasswordHasherInterface $passwordHasher)
    {
        $this->passwordHasher = $passwordHasher;
    }

    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create();


        $user = new User();

        $user->setRoles(['agriculteur']);
        $user->setUsername($faker->name());
        $user->setSurnameUser($faker->name());
        $user->setUserDateBorn(new DateTime($faker->date()));
        $user->setUserPhone($faker->phoneNumber());
        $user->setUserAddress($faker->address());
        $user->setEmail($faker->email());

        $hashedPassword = $this->passwordHasher->hashPassword($user, '###147258369Agri');

        $user->setPassword($hashedPassword);

        $manager->persist($user);
        $manager->flush();

        $n_employees = 25;

        for ($i = 0; $i < $n_employees; $i++)
        {
            $employee = new Employes();

            $employee->setNomEmploye($faker->name());
            $employee->setPrenomEmploye($faker->name());
            $employee->setDateNaissanceEmploye(new DateTime($faker->date()));
            $employee->setDateEmbauche(new DateTime($faker->date()));
            $employee->setSalaire($faker->randomFloat(1, 2000, 20000));
            $employee->setFonction($faker->text(18));
            $employee->setIdUser($user);
            $employee->setSexeEmploye("homme");

            $manager->persist($employee);

            $this->addReference("employee_$i", $employee);

            $manager->flush();

        }

        // ***
        for ($i = 0; $i < 16; $i++)
        {
            $project = new Project();

            $project->setName($faker->text(32));
            $project->setDescription($faker->text(256));
            $project->setState(State::fromInt($faker->randomDigit() % 3));

            $startDate = new DateTime($faker->date());
            $project->setStartDate($startDate);

            $endDate = new DateTime($faker->date());

            while ($endDate <= $startDate) 
            {
                $endDate = new DateTime($faker->date());
            }

            $project->setEndDate($endDate);

            $project->setDeadline($faker->dateTimeBetween('tomorrow', '+1 year'));
            $project->setBudget($faker->randomFloat(1, 2000, 20000));

            $project->setUser($user);

            $infrastructure = new Infrastructures();
            $infrastructure->setNomInfrastructure($faker->unique()->word());
            $infrastructure->setTypeInfrastructure('silos');
            $infrastructure->setDescriptionInfrastructure($faker->text(100));
            $infrastructure->setEtatInfrastructure('en bonne etat');
            $infrastructure->setIdUser($user);
            $project->setInfrastructure($infrastructure);
            $manager->persist($infrastructure);
            
            $manager->persist($project);

            $user->addProject($project);


            for ($j = 0; $j < 16; $j++)
            {
                $task = new Task();

                $task->setName($faker->text(32));
                $task->setDescription($faker->text(64));
                $task->setStartDate(new DateTime());
                $task->setEndDate($faker->dateTimeBetween('tomorrow', '+1 year'));
                $task->setPriority(Priority::fromInt($faker->randomDigit() % 3));
                $task->setState(State::fromInt($faker->randomDigit() % 3));
                $task->setType(TaskType::fromInt($faker->randomDigit() % 3));
                $task->setProject($project);

                $randomIndex = $faker->numberBetween(0, $n_employees - 1);

                $randomEmployee = $this->getReference("employee_$randomIndex", Employes::class);

                $task->addEmployee($randomEmployee);

                $manager->persist($task);
                $manager->flush();

                $project->addTask($task);
            }

            $manager->persist($project);
        }
        

        $manager->flush();
    }
}
