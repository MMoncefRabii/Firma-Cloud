<?php

namespace App\Tests\Controller;

use App\Controller\AccountLifecycleController;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Csrf\CsrfToken;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;

final class AccountLifecycleSecurityTest extends TestCase
{
    public function testAccountArchiveRejectsInvalidCsrfWithoutChangingAccount(): void
    {
        $csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfTokenManager->expects(self::once())
            ->method('isTokenValid')
            ->with(self::callback(static fn (CsrfToken $token): bool =>
                $token->getId() === 'archive_account' && $token->getValue() === 'invalid'
            ))
            ->willReturn(false);

        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn(new User());

        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn($token);
        $tokenStorage->expects(self::never())->method('setToken');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects(self::never())->method('flush');

        $container = new ContainerBuilder();
        $container->set('security.csrf.token_manager', $csrfTokenManager);
        $container->set('security.token_storage', $tokenStorage);

        $controller = new AccountLifecycleController();
        $controller->setContainer($container);

        try {
            $controller->archive(
                Request::create('/account/archive', 'POST', ['_token' => 'invalid']),
                $entityManager,
                $tokenStorage,
            );
            self::fail('An invalid CSRF token must be denied.');
        } catch (AccessDeniedException $exception) {
            self::assertSame('Invalid CSRF token.', $exception->getMessage());
        }
    }
}
