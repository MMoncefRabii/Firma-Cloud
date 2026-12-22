<?php

namespace App\Security;

use App\Entity\Enum\AccountStatus;
use App\Entity\User;
use App\Repository\UserRepository;
use League\OAuth2\Client\Token\AccessToken;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\RouterInterface;
use KnpU\OAuth2ClientBundle\Client\ClientRegistry;
use Symfony\Component\HttpFoundation\RedirectResponse;
use KnpU\OAuth2ClientBundle\Client\OAuth2ClientInterface;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

use Symfony\Component\Security\Http\SecurityRequestAttributes;
use App\Security\OauthRegistrationService\OauthRegistrationService;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuthAuthenticator;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use KnpU\OAuth2ClientBundle\Security\Authenticator\OAuth2Authenticator;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

abstract class AbstractOAuthenticator extends OAuth2Authenticator
{
    use TargetPathTrait;


    protected string $serviceName;
    public function __construct(
        private readonly ClientRegistry $clientRegistry,
        private readonly RouterInterface $router,
        private readonly UserRepository $repository,
        private readonly OauthRegistrationService $registrationService,
        #[Autowire('%env(OAUTH_GOOGLE_CLIENT_ID)%')]
        private readonly string $googleClientId,
        #[Autowire('%env(OAUTH_GOOGLE_CLIENT_SECRET)%')]
        private readonly string $googleClientSecret,
        private readonly LoggerInterface $logger,
    ) {}
    public function supports(Request $request): ?bool
    {
        return 'auth_outh_check' === $request->attributes->get('_route') &&
            $request->get('service') === $this->serviceName;
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): ?Response
    {
        $targetPath = $this->getTargetPath($request->getSession(), $firewallName);
        if ($targetPath) {
            return new RedirectResponse($targetPath);
        }

        return new RedirectResponse($this->router->generate('HomePage'));
    }

    protected function getTargetPath($session, string $firewallName): ?string
    {
        // Implement the logic to get the target path
        return null;
    }
    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): ?Response
    {
        $errorMessage = $exception->getMessage();
        $this->logger->warning('OAuth authentication failed.', [
            'provider' => $this->serviceName,
            'exception_class' => $exception::class,
        ]);
        if ($request->hasSession()) {
            $request->getSession()->set(SecurityRequestAttributes::AUTHENTICATION_ERROR, $exception);
        }
        

        if ($errorMessage === 'Votre compte a été suspendu') {
            return new RedirectResponse($this->router->generate('is_banned'));
        }
    
        if ($errorMessage === 'Votre compte a été déposé') {
            return new RedirectResponse($this->router->generate('is_archived'));
        }
        
        // Implement the logic to handle a failed authentication
        return new RedirectResponse($this->router->generate('app_login'));
    }




  

public function authenticate(Request $request): SelfValidatingPassport
{
    if (
        trim($this->googleClientId) === ''
        || trim($this->googleClientSecret) === ''
        || str_contains($this->googleClientId, 'CHANGE_ME')
        || str_contains($this->googleClientSecret, 'CHANGE_ME')
    ) {
        $this->logger->error('OAuth provider configuration is missing or invalid.', ['provider' => $this->serviceName]);
        throw new CustomUserMessageAuthenticationException('Sign-in is temporarily unavailable. Please try again later.');
    }

    try {
        $credentials = $this->fetchAccessToken($this->getClient());
        $resourceOwner = $this->getRessourcesOwnerFromCredentials($credentials);
    } catch (\Throwable $exception) {
        $this->logger->error('OAuth provider request failed.', [
            'provider' => $this->serviceName,
            'exception_class' => $exception::class,
        ]);

        throw new CustomUserMessageAuthenticationException('Sign-in is temporarily unavailable. Please try again later.');
    }

    $user = $this->getUserFromRessourceOwner($resourceOwner, $this->repository);

    if (null === $user) {
        $user = $this->registrationService->registerUser($resourceOwner, $this->repository);
    }

    // ❌ Verificamos si el usuario está baneado o archivado
    if ($user instanceof User) {
        if ($user->getAccountStatus() === AccountStatus::BANNED) {
            throw new CustomUserMessageAuthenticationException('Votre compte a été suspendu');
        }
        if ($user->getAccountStatus() === AccountStatus::ARCHIVED) {
            throw new CustomUserMessageAuthenticationException('Votre compte a été déposé');
        }
        if ($user->getAccountStatus() === AccountStatus::DELETED) {
            throw new CustomUserMessageAuthenticationException('Votre compte a été supprimé');
        }
    }

    return new SelfValidatingPassport(
        userBadge: new UserBadge(
            $user->getUserIdentifier(),
            fn() => $user
        ),
        badges: [
            new RememberMeBadge()
        ]
    );
}

    private function getClient(): OAuth2ClientInterface
    {
        return $this->clientRegistry->getClient($this->serviceName);
    }

    public function getRessourcesOwnerFromCredentials(AccessToken $credentials): ResourceOwnerInterface
    {
        /** @var \League\OAuth2\Client\Provider\ResourceOwnerInterface $resourceOwner */
        $resourceOwner = $this->getClient()->fetchUserFromToken($credentials);
        return $resourceOwner;
    }

   
    abstract protected function getUserFromRessourceOwner(ResourceOwnerInterface $ressourceOwner, UserRepository $userRepository): ?User;
}
