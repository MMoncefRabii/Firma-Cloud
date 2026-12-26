<?php

namespace App\Tests\Entity;

use App\Entity\Employes;
use App\Entity\Task;
use App\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

final class EmployesEntityTest extends TestCase
{
    public function testHiringDateBeforeEighteenthBirthdayAddsViolation(): void
    {
        $employee = (new Employes())
            ->setNomEmploye('Taylor')
            ->setPrenomEmploye('Alex')
            ->setSexeEmploye('Homme')
            ->setDateNaissanceEmploye(new \DateTimeImmutable('2000-06-15'))
            ->setDateEmbauche(new \DateTimeImmutable('2018-06-14'))
            ->setSalaire(100.0)
            ->setFonction('Agent')
            ->setIdUser(new User());
        $validator = Validation::createValidatorBuilder()
            ->enableAttributeMapping()
            ->getValidator();
        $violations = $validator->validate($employee);

        self::assertCount(1, $violations);
        self::assertSame(
            "La date d'embauche doit être supérieure à la date de naissance + 18 ans.",
            $violations[0]->getMessage(),
        );
    }

    public function testTaskAssociationStaysSynchronized(): void
    {
        $employee = new Employes();
        $task = new Task();

        $employee->addTask($task);
        self::assertTrue($task->getEmployees()->contains($employee));

        $employee->removeTask($task);
        self::assertFalse($task->getEmployees()->contains($employee));
    }
}
