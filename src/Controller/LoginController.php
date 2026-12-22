<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Enum\AccountStatus;
use Doctrine\ORM\EntityManagerInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Psr\Log\LoggerInterface;

final class LoginController extends AbstractController
{
    // Define constants at the class level

    // uSERS for test: email io@firma.com - pass  1400MTRSSeww@$
    private const SCOPES = [
        'google' => [],
    ];

    #[Route('user/login', name: 'app_login', methods: ['GET', 'POST'])]
    public function login(
        Request $request,
        AuthenticationUtils $authenticationUtils,
        ValidatorInterface $validator
    ): Response {
        $errors = [];
        $lastUsername = $authenticationUtils->getLastUsername();

        // Process only if POST
        if ($request->isMethod('POST')) {
            $email = $request->request->get('_username');
            $password = $request->request->get('_password');

            // Validate email
            $emailConstraint = new Assert\Email();
            $emailConstraint->message = 'Format email invalide';
            $emailErrors = $validator->validate($email, $emailConstraint);
            if (count($emailErrors)) {
                $errors['email'] = $emailErrors[0]->getMessage();
            }

            // Validate password not empty
            if (empty($password)) {
                $errors['password'] = 'Le mot de passe est requis';
            }

            // If no errors, let Symfony handle authentication
            if (empty($errors)) {
                return $this->redirectToRoute('app_login_check');
            }
        }

        // Get authentication errors from Symfony
        $authError = $authenticationUtils->getLastAuthenticationError();

        return $this->render('FrontOffice/User/login/index.html.twig', [
            'last_username' => $lastUsername,
            'errors' => $errors,
            'auth_error' => $authError,
        ]);
    }

    #[Route("/user/oauth/connect/{service}", name: "auth_oauth_connect", methods: ['GET'])]
    public function connectGoogle(string $service, ClientRegistry $clientRegistry, LoggerInterface $logger): Response
    {
        if (! in_array($service, array_keys(self::SCOPES), true)) {
            throw $this->createNotFoundException();
        }
        try {
            return $clientRegistry
                ->getClient('google')
                ->redirect(self::SCOPES['google'], []);
        } catch (\Throwable $exception) {
            $logger->error('OAuth authorization redirect could not be created.', [
                'provider' => 'google',
                'exception_class' => $exception::class,
            ]);

            return new Response('Sign-in is temporarily unavailable. Please try again later.', Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }



    #[Route("/auth/check/{service}", name: 'auth_outh_check', methods: ['GET'])]
    public function check(): Response
    {
        // This will be handled by security system
        return new Response(status: Response::HTTP_OK);
    }





    #[Route('/', name: 'app_home')]
    #[IsGranted('ROLE_USER')]
    public function home(EntityManagerInterface $entityManager): Response
    {
        $user = $this->getUser();

        if (!$user) {
            return $this->redirectToRoute('app_login');
        }

        if ($user instanceof User ) {
            if ($user->getAccountStatus() === AccountStatus::BANNED) {
                return $this->redirectToRoute('is_banned');
            }
            // En tus controladores o servicios de seguridad
            if ($user->getAccountStatus() === AccountStatus::ARCHIVED) {
                // Redirigir o mostrar mensaje de acceso denegado
                return $this->redirectToRoute('is_archived');
            }
            if ($user->getAccountStatus() === AccountStatus::DELETED) {
                return $this->redirectToRoute('app_login');
            }
            $user->setIsOnline(true);
          
            $entityManager->flush();

            $roles = $user->getRoles();
            if (in_array('ROLE_ADMIN', $roles)) {
                return $this->redirectToRoute('app_admin');
            }

            return $this->redirectToRoute('HomePage');
        }
        

        // Fallback in case user is not an instance of User
        return $this->redirectToRoute('app_login');
    }

    
    

    #[Route('/user/logout', name: 'app_logout')]
    #[IsGranted('ROLE_USER')]
    public function logout(EntityManagerInterface $entityManager): never
    {
        $user = $this->getUser();
        if ($user instanceof User) {
            $user->setIsOnline(false);
            $entityManager->flush();
        }

        // This method is intentionally empty as Symfony handles the logout
        // The never return type indicates this method won't return
        throw new \LogicException('This method should not be called directly.');
    }

}


// adminAdr@firma.com 1400MtR@20!
// ss@firma.com Bistro2025$
