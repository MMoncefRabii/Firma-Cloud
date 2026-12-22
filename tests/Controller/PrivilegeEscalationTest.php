<?php

namespace App\Tests\Controller;

use App\Controller\UserController;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Twig\Environment;

final class PrivilegeEscalationTest extends TestCase
{
    /**
     * @dataProvider elevatedRoleInputs
     */
    public function testRegistrationCannotGrantAdministrativeRoles(string $submittedRole): void
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('findOneBy')->willReturn(null);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')->with(User::class)->willReturn($repository);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $csrfTokenManager = $this->createMock(CsrfTokenManagerInterface::class);
        $csrfTokenManager->method('isTokenValid')->willReturn(true);

        $twig = $this->createMock(Environment::class);
        $twig->expects(self::once())
            ->method('render')
            ->with(
                'FrontOffice/user/register.html.twig',
                self::callback(static function (array $context): bool {
                    self::assertArrayHasKey('role', $context['errors']);

                    return true;
                }),
            )
            ->willReturn('registration form');

        $container = new ContainerBuilder();
        $container->set('twig', $twig);

        $controller = new UserController();
        $controller->setContainer($container);

        $request = Request::create('/user/register', 'POST', [
            '_csrf_token' => 'valid',
            'nom' => 'Alex',
            'prenom' => 'Smith',
            'adresse' => '12 Main Street',
            'dateNaissance' => '1990-01-01',
            'telephone' => '0612345678',
            'role' => $submittedRole,
            'email' => 'alex@example.com',
            'password' => 'secure-pass1!',
            'confirmPassword' => 'secure-pass1!',
        ]);

        $response = $controller->register(
            $request,
            $this->createMock(\Symfony\Component\Validator\Validator\ValidatorInterface::class),
            $this->createMock(UserPasswordHasherInterface::class),
            $entityManager,
            $csrfTokenManager,
            $this->createMock(TokenStorageInterface::class),
            $this->createMock(UserCheckerInterface::class),
            $this->createMock(LoggerInterface::class),
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertSame('registration form', $response->getContent());
    }

    public static function elevatedRoleInputs(): array
    {
        return [
            'admin choice' => ['admin'],
            'role name injection' => ['ROLE_ADMIN'],
        ];
    }
}
