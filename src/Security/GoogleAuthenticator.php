<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\RessourcesOwnerInterface;
use League\OAuth2\Client\Provider\GoogleUser;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;

class GoogleAuthenticator extends AbstractOAuthenticator
{

    protected string $serviceName = 'google';


    protected function getUserFromRessourceOwner(ResourceOwnerInterface $ressourceOwner, UserRepository $userRepository): ?User
    {
        if (!$ressourceOwner instanceof GoogleUser) {
            throw new \RuntimeException('Expected a GoogleUser instance');
        }
        if (($ressourceOwner->toArray()['email_verified'] ?? false) !== true) {
            throw new AuthenticationException('Email not verified');
        }
        return $userRepository->findOneBy([
            'googleId' => $ressourceOwner->getId(),
            'email' => $ressourceOwner->getEmail()
        ]);
    }
}
