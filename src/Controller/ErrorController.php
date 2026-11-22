<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ErrorController extends AbstractController
{
    #[Route('/error', name: 'app_error')]
    public function show404(): Response
    {
        return $this->render('Errors/404.html.twig', [
            'controller_name' => 'ErrorController',
        ]);
    }

    public function accessDenied(): Response
    {
        return $this->redirectToRoute('app_error');
    }
}