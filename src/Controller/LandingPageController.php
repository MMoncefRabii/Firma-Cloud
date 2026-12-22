<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Security\Core\User\UserInterface;
use App\Entity\User;
use App\Entity\Enum\AccountStatus;

final class LandingPageController extends AbstractController
{
    #[Route('/homepage', name: 'HomePage')]
    #[IsGranted('ROLE_USER')]
    #[IsGranted('ACCESS_PAGE', subject: 'user')]
    public function index(User $user): Response
    {
        if ($user->getAccountStatus() === AccountStatus::BANNED) {
            return $this->redirectToRoute('is_banned');
        }
        if ($user->getAccountStatus() === AccountStatus::ARCHIVED) {
            return $this->redirectToRoute('is_archived');
        }

        return $this->render('FrontOffice/index.html.twig', [
            'controller_name' => 'LandingPageController',
            
        ]);
    }
    
    #[Route('/userBanned', name: 'is_banned')]
    public function isBannedFront(): Response
    {
        return $this->render('BackOffice/users/isBanned.html.twig', [
            'controller_name' => 'LandingPageController',
        ]);
    }
    #[Route('/userArchived', name: 'is_archived')]
    public function isArchiveedFront(): Response
    {
        return $this->render('BackOffice/users/archived.html.twig', [
            'controller_name' => 'LandingPageController',
        ]);
    }
    #[Route('/loginPage', name: 'LoginPage')]
    public function login_page(): Response
    {
        return $this->render('FrontOffice/User/login.html.twig', [
            'controller_name' => 'LandingPageController',
        ]);
    }
    #[Route('/registerPage', name: 'RegisterPage')]
    public function createuserlandingpage(): Response
    {
        return $this->render('FrontOffice/User/register.html.twig', [
            'controller_name' => 'LandingPageController',
        ]);
    }
    #[Route('/forgotpasswordPage', name: 'ForgotPasswordPage')]
    public function forgotPasswordPage(): Response
    {
        return $this->render('FrontOffice/User/forget.html.twig', [
            'controller_name' => 'LandingPageController',
        ]);
    }
}
