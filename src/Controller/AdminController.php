<?php

namespace App\Controller;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class AdminController extends AbstractController
{
    #[Route('/create-admin', name: 'create_admin')]
    public function createAdmin(
        Request $request,
        EntityManagerInterface $entityManager,
        UserPasswordHasherInterface $passwordHasher
    ): Response {
        // Check if admin already exists
        $existingAdmin = $entityManager->getRepository(User::class)
            ->findOneBy(['email' => 'admin@yourdomain.com']);

        if ($existingAdmin) {
            return new Response('Admin user already exists!');
        }

        // Retrieve the password from the request
        $adminPassword = $request->request->get('password');

        // Optionally, validate the password (you can customize this)
        if (empty($adminPassword)) {
            return new Response('Password cannot be empty!', Response::HTTP_BAD_REQUEST);
        }

        // Create a new admin user : curl.exe -X POST http://127.0.0.1:8000/create-admin -H "Content-Type: application/x-www-form-urlencoded" -d "password=your_password"
        $admin = new User();

        $admin->setEmail('admin2@firma.com');
        $admin->setUsername('Lina Mhiri');
        $admin->setSurnameUser('Administrator');
        $admin->setUserDateBorn(new \DateTime('2025-01-01'));
        $admin->setUserPhone('+240555213697');
        $admin->setUserAddress('Sfax, Tunisia');
        $admin->setIsBanned(false);
        $admin->setIsOnline(false);
        $admin->setIsArchived(false);
        $admin->setIsVerified(true);

        // Set admin role
        $admin->setRoles(['ROLE_ADMIN', 'ROLE_USER']);

        // Hash the password
        $hashedPassword = $passwordHasher->hashPassword(
            $admin,
            $adminPassword // Use the password from the request
        );
        $admin->setPassword($hashedPassword);

        // Save to database
        $entityManager->persist($admin);
        $entityManager->flush();

        return new Response('Admin user created successfully!');
    }

    // curl.exe -X POST http://127.0.0.1:8000/create-user -H "Content-Type: application/x-www-form-urlencoded" -d "password=your_password&role=ROLE_CLIENT"

    // #[Route('/create-user', name: 'create_user')]
    // public function createUser(
    //     Request $request,
    //     EntityManagerInterface $entityManager,
    //     UserPasswordHasherInterface $passwordHasher
    // ): Response {
    //     // Check if user already exists by email
    //     $existingUser = $entityManager->getRepository(User::class)
    //         ->findOneBy(['email' => 'user@yourdomain.com']);

    //     if ($existingUser) {
    //         return new Response('User already exists!');
    //     }

    //     // Retrieve the password from the request
    //     $userPassword = $request->request->get('password');

    //     // Optionally, validate the password (you can customize this)
    //     if (empty($userPassword)) {
    //         return new Response('Password cannot be empty!', Response::HTTP_BAD_REQUEST);
    //     }

    //     // Retrieve the role from the request
    //     $role = $request->request->get('role');

    //     // Validate role (optional, but important to ensure valid role input)
    //     if (!in_array($role, ['Client', 'Fournisseur', 'Agriculteur'])) {
    //         return new Response('Invalid role!', Response::HTTP_BAD_REQUEST);
    //     }

    //     // Create a new user (client, fournisseur, or agriculteur)
    //     $user = new User();
    //     $user->setEmail('lina@firma.com');
    //     $user->setUsername('User Name');
    //     $user->setSurnameUser('User Surname');
    //     $user->setUserDateBorn(new \DateTime('1990-01-01'));
    //     $user->setUserPhone('+240555213698');
    //     $user->setUserAddress('Sfax, Tunisia');
    //     $user->setIsBanned(false);
    //     $user->setIsOnline(false);

    //     // Set the user role dynamically based on the input
    //     $user->setRoles(['ROLE_USER',$role]);

    //     // Hash the password
    //     $hashedPassword = $passwordHasher->hashPassword(
    //         $user,
    //         $userPassword // Use the password from the request
    //     );
    //     $user->setPassword($hashedPassword);

    //     // Save to database
    //     $entityManager->persist($user);
    //     $entityManager->flush();

    //     return new Response('User created successfully with role: ' . $role);
    // }
}
