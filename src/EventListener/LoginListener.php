<?php
namespace App\EventListener;

use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

class LoginListener
{
    private $urlGenerator;

    public function __construct(UrlGeneratorInterface $urlGenerator)
    {
        $this->urlGenerator = $urlGenerator;
    }

    public function onSecurityInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $user = $event->getAuthenticationToken()->getUser();

        // Depuración: Verifica los roles del usuario
        error_log('User roles: ' . print_r($user->getRoles(), true));

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            error_log('Redirecting to admin dashboard'); // Log para admin
            $response = new RedirectResponse(
                $this->urlGenerator->generate('app_admin')
            );
        } else {
            error_log('Redirecting to homepage'); // Log para otros usuarios
            $response = new RedirectResponse(
                $this->urlGenerator->generate('Homepage')
            );
        }

        // Establece la redirección
        $event->getRequest()->getSession()->set('_security.main.target_path', $response->getTargetUrl());
    }
}