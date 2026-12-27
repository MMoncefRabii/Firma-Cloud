<?php

namespace App\DataFixtures;

use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class E2eFixtures extends Fixture implements FixtureGroupInterface
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        if (getenv('APP_ENV') !== 'test') {
            throw new \LogicException('E2E fixtures may only be loaded in the test environment.');
        }

        $email = getenv('E2E_USER_EMAIL') ?: 'e2e@example.test';
        $password = getenv('E2E_USER_PASSWORD') ?: 'E2eTest!2026';

        $user = (new User())
            ->setEmail($email)
            ->setUsername('E2e')
            ->setSurnameUser('Tester')
            ->setRoles(['ROLE_USER']);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $manager->persist($user);
        $manager->flush();
    }

    public static function getGroups(): array
    {
        return ['e2e'];
    }
}
