<?php

namespace App\Controller;

use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\User;
use App\Entity\Enum\AccountStatus;
use App\Form\UserType;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Psr\Log\LoggerInterface;




final class UserController extends AbstractController
{
    #[Route('/user', name: 'app_user')]
    #[IsGranted('ROLE_USER')]
    public function index(): Response
    {
        return $this->redirectToRoute('app_error');
    }

    #[Route('user/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(
        Request $request,
        ValidatorInterface $validator,
        UserPasswordHasherInterface $passwordHasher,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrfTokenManager,
        TokenStorageInterface $tokenStorage,  // Para guardar el token de autenticación
        UserCheckerInterface $userChecker,    // Para verificar el usuario antes de loguearlo
        LoggerInterface $logger
    ): Response {
        // Para solicitudes GET, mostrar el formulario con valores iniciales
        if ($request->isMethod('GET')) {
            return $this->render('FrontOffice/user/register.html.twig', [
                'errors' => [],
                'old' => []
            ]);
        }

        // Procesar el formulario POST
        if ($request->isMethod('POST')) {
            $data = $request->request->all();
            $errors = [];
            $allowedRoles = [
                'agriculteur' => 'ROLE_AGRICULTEUR',
                'fournisseur' => 'ROLE_FOURNISSEUR',
                'client' => 'ROLE_CLIENT',
            ];
            $selectedRole = isset($data['role']) && is_string($data['role'])
                ? ($allowedRoles[$data['role']] ?? null)
                : null;

            // Validar token CSRF
            $token = $data['_csrf_token'] ?? '';
            if (!$csrfTokenManager->isTokenValid(new CsrfToken('register', $token))) {
                $errors['csrf'] = 'Jeton CSRF non valide.';
            }

            // Validaciones
            if (empty($data['nom']) || !preg_match('/^[a-zA-ZÀ-ÿ\s]{2,}$/', $data['nom'])) {
                $errors['nom'] = 'Le nom doit contenir au moins 2 caractères alphabétiques';
            }

            if (empty($data['prenom']) || !preg_match('/^[a-zA-ZÀ-ÿ\s]{2,}$/', $data['prenom'])) {
                $errors['prenom'] = 'Le prénom doit contenir au moins 2 caractères alphabétiques';
            }

            if (empty($data['adresse'])) {
                $errors['adresse'] = 'L\'adresse est requise';
            }

            if (empty($data['dateNaissance'])) {
                $errors['dateNaissance'] = 'La date de naissance est requise';
            } else {
                $dateNaissance = \DateTime::createFromFormat('Y-m-d', $data['dateNaissance']);
                if (!$dateNaissance || $dateNaissance > new \DateTime()) {
                    $errors['dateNaissance'] = 'Date de naissance invalide';
                }
            }

            if (empty($data['telephone']) || !preg_match('/^\+?\d{1,4}[1-9]\d{8}$/', $data['telephone'])) {
                $errors['telephone'] = 'Numéro de téléphone invalide';
            }



            if ($selectedRole === null) {
                $errors['role'] = 'Veuillez sélectionner un rôle valide';
            }

            if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Email invalide';
            }

            // Verificar si el email ya existe
            $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $data['email']]);
            if ($existingUser) {
                $errors['email'] = 'Cet email est déjà utilisé';
            }

            if (empty($data['password'])) {
                $errors['password'] = 'Le mot de passe est requis';
            } elseif (strlen($data['password']) < 8) {
                $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères';
            } elseif (!preg_match('/[0-9]/', $data['password'])) {
                $errors['password'] = 'Le mot de passe doit contenir au moins un chiffre';
            } elseif (!preg_match('/[^A-Za-z0-9]/', $data['password'])) {
                $errors['password'] = 'Le mot de passe doit contenir au moins un caractère spécial';
            }

            if ($data['password'] !== $data['confirmPassword']) {
                $errors['confirmPassword'] = 'Les mots de passe ne correspondent pas';
            }

            // Si no hay errores, crear el usuario
            if (empty($errors)) {
                try {
                    $user = new User();
                    $user->setUsername($data['nom'])
                        ->setSurnameUser($data['prenom'])
                        ->setUserAddress($data['adresse'])
                        ->setUserDateBorn(new \DateTime($data['dateNaissance']))
                        ->setUserPhone($data['telephone'])
                        ->setRoles([$selectedRole])
                        ->setEmail($data['email'])
                        ->setIsOnline(true)
                        ->setAccountStatus(AccountStatus::ACTIVE)
                        ->setIsVerified(true)
                        ->setPassword($passwordHasher->hashPassword($user, $data['password']));
                        

                    $entityManager->persist($user);
                    $entityManager->flush();

                    $this->addFlash('success', 'Compte créé avec succès!');

                    // Autenticar manualmente al usuario sin FormLoginAuthenticator
                    $userChecker->checkPreAuth($user);  // Verificar si el usuario puede autenticarse
                    $token = new UsernamePasswordToken($user, 'main', $user->getRoles());
                    $tokenStorage->setToken($token);  // Guardar el token de autenticación

                    return $this->redirectToRoute('HomePage');  // Redirigir después del login
                } catch (\Exception $e) {
                    $logger->error('User registration failed.', ['exception' => $e]);
                    $errors['database'] = 'Une erreur est survenue. Veuillez réessayer.';
                }
            }

            // Si hay errores, volver al formulario con los errores y datos antiguos
            return $this->render('FrontOffice/user/register.html.twig', [
                'errors' => $errors,
                'old' => $data
            ]);
        }
        return $this->redirectToRoute('app_error');
    }



    // #[Route('user/admin', name: 'app_admin', methods: ['GET', 'POST'])]
    // public function app_admin(): Response
    // {
    //     return $this->render('BackOffice/users/users.html.twig');
    // }


    // #[IsGranted("ROLE_ADMIN")]
    #[Route('user/admin', name: 'app_admin')]
    #[IsGranted('ROLE_ADMIN')]
    public function userList(EntityManagerInterface $em): Response
    {
        $users = $em->getRepository(User::class)->findAll();

        // Filtramos usuarios que no tienen el rol ROLE_ADMIN
        $filteredUsers = array_filter($users, function (User $user) {
            return !in_array('ROLE_ADMIN', $user->getRoles(), true)
                && $user->getAccountStatus() !== AccountStatus::DELETED;
        });

        return $this->render('BackOffice/users/users.html.twig', [
            'users' => $filteredUsers
        ]);
    }

    #[Route('/user/admin/{type?}', name: 'app_admin_type')]
    #[IsGranted('ROLE_ADMIN')]
    public function userListType(EntityManagerInterface $em, Request $request, string $type = null): Response
    {
    $users = $em->getRepository(User::class)->findAll();
    $filteredUsers = array_filter($users, fn(User $user) => !in_array('ROLE_ADMIN', $user->getRoles(), true)
        && $user->getAccountStatus() !== AccountStatus::DELETED);

    // Define role mapping
    $roleTypes = [
        'agriculteurs' => 'ROLE_AGRICULTEUR',
        'fournisseurs' => 'ROLE_FOURNISSEUR', 
        'clients' => 'ROLE_CLIENT'
    ];

    // Filter by type if specified
    if ($type && array_key_exists($type, $roleTypes)) {
        $filteredUsers = array_filter($filteredUsers, fn($user) => in_array($roleTypes[$type], $user->getRoles()));
    }

        return $this->render('BackOffice/users/users.html.twig', [
        'users' => $filteredUsers,
        'currentType' => $type ?? 'all',
        'app' => ['request' => $request] // This makes request available in base template
    ]);
}
    

    #[Route('/user/admin/{id}/archive', name: 'user_archive', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function archive(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('user_archive'.$user->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // Cambiamos a una actualización en lugar de eliminación
        $user->setAccountStatus(AccountStatus::ARCHIVED);
        $user->setIsOnline(false);
        $em->flush();

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/user/admin/{id}/unarchive', name: 'user_unarchive', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function unArchive(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('user_unarchive'.$user->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

         // Verificar si el usuario existe
         if (!$user) {
            throw $this->createNotFoundException('Utilisateur introuvableo');
        }

        // Desbanear al usuario
        $user->setAccountStatus(AccountStatus::ACTIVE);

        // Persistir los cambios en la base de datos
        $em->persist($user);
        $em->flush(); // Guarda los cambios

        // Redirigir a la ruta deseada
        return $this->redirectToRoute('app_admin');
    }

    #[Route('/user/admin/{id}/ban', name: 'user_ban', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function bannUser(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('user_ban'.$user->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // Asumimos que $user es un objeto de tipo User que ya has recuperado a través de la inyección de dependencias o un método.

        // Establecer el estado de baneo
        $user->setAccountStatus(AccountStatus::BANNED);
        $user->setIsOnline(false);

        // Persistir los cambios en la base de datos
        $em->persist($user);
        $em->flush(); // Guarda los cambios

        // Redirigir a la ruta deseada
        return $this->redirectToRoute('app_admin');
    }

    #[Route('/user/admin/{id}/unban', name: 'user_unban', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function desbloquearCuenta(Request $request, User $user, EntityManagerInterface $em): Response
    {
        if (!$this->isCsrfTokenValid('user_unban'.$user->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // Verificar si el usuario existe
        if (!$user) {
            throw $this->createNotFoundException('Usuario no encontrado');
        }

        // Desbanear al usuario
        $user->setAccountStatus(AccountStatus::ACTIVE);

        // Persistir los cambios en la base de datos
        $em->persist($user);
        $em->flush(); // Guarda los cambios

        // Redirigir a la ruta deseada
        return $this->redirectToRoute('app_admin');
    }


    #[Route('/homepage/update', name: 'app_update_user', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function update_user(
        Request $request,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrfTokenManager,
        UserPasswordHasherInterface $passwordHasher,
        LoggerInterface $logger
    ): Response {
        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('L\'utilisateur n\'est pas authentifié ou non valide.');
        }

        $data = $request->request->all();
        $errors = [];

        // Validación CSRF
        $token = $data['_csrf_token'] ?? '';
        if (!$csrfTokenManager->isTokenValid(new CsrfToken('update_user', $token))) {
            $errors['csrf'] = 'Jeton CSRF invalide.';
        }

        // Validación de campos
        if (empty($data['username']) || !preg_match('/^[a-zA-ZÀ-ÿ\s]{2,}$/', $data['username'])) {
            $errors['username'] = 'Le nom d\'utilisateur doit contenir au moins 2 caractères alphabétiques';
        }

        if (empty($data['firstname']) || !preg_match('/^[a-zA-ZÀ-ÿ\s]{2,}$/', $data['firstname'])) {
            $errors['firstname'] = 'Le prénom doit contenir au moins 2 caractères alphabétiques';
        }

        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Email invalide';
        } else {
            if ($data['email'] !== $user->getEmail()) {
                $existingUser = $entityManager->getRepository(User::class)->findOneBy(['email' => $data['email']]);
                if ($existingUser) {
                    $errors['email'] = 'Cet email est déjà utilisé';
                }
            }
        }

        if (!empty($data['phone']) && !preg_match('/^\+?\d{1,4}[1-9]\d{8}$/', $data['phone'])) {
            $errors['phone'] = 'Numéro de téléphone invalide';
        }

        // Validación de contraseña si se proporciona
        $password = $data['password'] ?? null;
        if ($password) {
            if (strlen($password) < 8) {
                $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères';
            } elseif (!preg_match('/[0-9]/', $password)) {
                $errors['password'] = 'Le mot de passe doit contenir au moins un chiffre';
            } elseif (!preg_match('/[^A-Za-z0-9]/', $password)) {
                $errors['password'] = 'Le mot de passe doit contenir au moins un caractère spécial';
            }
        }

        // Si hay errores, responde en JSON si es AJAX
        if (!empty($errors)) {
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'errors' => $errors], 400);
            }
            return $this->render('base.html.twig', [
                'errors' => $errors,
                'old' => $data
            ]);
        }

        // Sin errores, actualizamos el perfil
        try {
            $user->setUsername($data['username'])
                ->setSurnameUser($data['firstname'])
                ->setEmail($data['email'])
                ->setUserAddress($data['address'] ?? '')
                ->setUserPhone($data['phone'] ?? '');

            if ($password) {
                $user->setPassword($passwordHasher->hashPassword($user, $password));
            }

            $entityManager->flush();
            $this->addFlash('success', 'Profil mis à jour avec succès!');
        } catch (\Exception $e) {
            $logger->error('User profile update failed.', ['exception' => $e]);
            $errors['database'] = 'Une erreur est survenue. Veuillez réessayer.';
            if ($request->isXmlHttpRequest()) {
                return new JsonResponse(['success' => false, 'errors' => $errors], 500);
            }
            return $this->render('base.html.twig', [
                'errors' => $errors,
                'old' => $data
            ]);
        }

        // Respuesta según el tipo de petición
        if ($request->isXmlHttpRequest()) {
            return new JsonResponse(['success' => true]);
        }
        return $this->redirectToRoute('HomePage');
    }

    #[Route('/homepage/delete', name: 'app_delete_user', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete_user(
        Request $request,
        EntityManagerInterface $entityManager,
        CsrfTokenManagerInterface $csrfTokenManager,
        TokenStorageInterface $tokenStorage
    ): Response {
        // Obtener el usuario autenticado
        $user = $this->getUser();

        // Verificar que el usuario esté autenticado
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('Utilisateur non authentifié.');
        }

        // Validación CSRF
        $token = $request->request->get('_csrf_token');
        if (!$csrfTokenManager->isTokenValid(new CsrfToken('delete_user', $token))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('app_user_profile');
        }

        // Eliminar el usuario usando DQL o SQL nativo
        $userId = $user->getId(); // Obtener el ID del usuario autenticado

        // Opción 1: Usar DQL (recomendado)
        $entityManager->createQuery('DELETE FROM App\Entity\User u WHERE u.id = :id')
            ->setParameter('id', $userId)
            ->execute();

        // Opción 2: Usar SQL nativo (como en tu ejemplo)
        // $conn = $entityManager->getConnection();
        // $sql = 'DELETE FROM user WHERE id = :id';
        // $stmt = $conn->prepare($sql);
        // $stmt->execute(['id' => $userId]);

        // Cerrar sesión
        $tokenStorage->setToken(null);
        $request->getSession()->invalidate();

        // Redirigir a la página de registro con un mensaje de éxito
        $this->addFlash('success', 'Votre compte a été supprimé avec succès.');
        return $this->redirectToRoute('app_register');
    }
}
