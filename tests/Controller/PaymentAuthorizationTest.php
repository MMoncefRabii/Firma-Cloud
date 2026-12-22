<?php

namespace App\Tests\Controller;

use App\Controller\ReservationsController;
use App\Entity\Reservations;
use App\Repository\ReservationsRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class PaymentAuthorizationTest extends TestCase
{
    public function testAnotherUsersReservationCannotStartPayment(): void
    {
        $reservation = new Reservations();
        $repository = $this->createMock(ReservationsRepository::class);
        $repository->method('find')->with(17)->willReturn($reservation);

        $authorizationChecker = $this->createMock(AuthorizationCheckerInterface::class);
        $authorizationChecker->expects(self::once())
            ->method('isGranted')
            ->with('OWNER', $reservation)
            ->willReturn(false);

        $container = new ContainerBuilder();
        $container->set('security.authorization_checker', $authorizationChecker);

        $controller = (new \ReflectionClass(ReservationsController::class))->newInstanceWithoutConstructor();
        $controller->setContainer($container);

        $this->expectException(AccessDeniedException::class);
        $controller->payement(Request::create('/reservations/payement/17', 'POST'), $repository, 17);
    }
}
