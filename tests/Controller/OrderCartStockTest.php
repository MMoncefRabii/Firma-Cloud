<?php

namespace App\Tests\Controller;

use App\Controller\CommandesController;
use App\Controller\ProduitsController;
use App\Entity\Produit;
use App\Entity\User;
use App\Entity\Notification;
use App\Service\CartTrackingService;
use App\Service\NotificationService;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\Connection;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Bundle\SecurityBundle\Security;

final class OrderCartStockTest extends TestCase
{
    public function testAddingAnExistingProductCannotExceedAvailableStock(): void
    {
        $product = $this->product(4);
        $session = $this->createMock(SessionInterface::class);
        $session->method('get')->with('panier', [])->willReturn([
            1 => ['quantite' => 2],
        ]);
        $session->expects(self::never())->method('set');

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn(new User());
        $cartTrackingService = $this->createMock(CartTrackingService::class);
        $cartTrackingService->expects(self::never())->method('synchronize');

        $response = (new ProduitsController())->ajouterAuPanier(
            $this->jsonRequest(['id' => 1, 'quantite' => 3]),
            $session,
            $this->entityManagerReturning($product),
            $security,
            $cartTrackingService
        );

        self::assertSame(400, $response->getStatusCode());
        self::assertFalse(json_decode($response->getContent(), true)['success']);
    }

    public function testAddingAnExistingProductMayReachButNotExceedAvailableStock(): void
    {
        $product = $this->product(4);
        $session = $this->createMock(SessionInterface::class);
        $session->method('get')->with('panier', [])->willReturn([
            1 => ['quantite' => 2],
        ]);
        $session->expects(self::once())
            ->method('set')
            ->with('panier', [
                1 => [
                    'nom' => 'Tomato',
                    'prix' => 3.5,
                    'quantite' => 4,
                ],
            ]);

        $user = new User();
        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($user);
        $cartTrackingService = $this->createMock(CartTrackingService::class);
        $cartTrackingService->expects(self::once())->method('synchronize')->with($user, [
            1 => [
                'nom' => 'Tomato',
                'prix' => 3.5,
                'quantite' => 4,
            ],
        ]);

        $response = (new ProduitsController())->ajouterAuPanier(
            $this->jsonRequest(['id' => 1, 'quantite' => 2]),
            $session,
            $this->entityManagerReturning($product),
            $security,
            $cartTrackingService
        );

        self::assertSame(200, $response->getStatusCode());
        $responseData = json_decode($response->getContent(), true);
        self::assertTrue($responseData['success']);
        self::assertSame([1 => 4], $responseData['stockAvailability']);
    }

    public function testCartUpdateRejectsAQuantityAboveAvailableStock(): void
    {
        $product = $this->product(3);
        $session = $this->createMock(SessionInterface::class);
        $session->expects(self::never())->method('set');

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn(new User());
        $cartTrackingService = $this->createMock(CartTrackingService::class);
        $cartTrackingService->expects(self::never())->method('synchronize');

        $response = (new ProduitsController())->mettreAJourPanier(
            $this->jsonRequest(['id' => 1, 'quantite' => 4]),
            $session,
            $this->entityManagerReturning($product),
            $security,
            $cartTrackingService
        );

        self::assertSame(409, $response->getStatusCode());
        $responseData = json_decode($response->getContent(), true);
        self::assertFalse($responseData['success']);
        self::assertSame(3, $responseData['stockAvailable']);
    }

    public function testCheckoutValidatesEveryCartLineBeforeChangingStockOrPersisting(): void
    {
        $availableProduct = $this->product(5);
        $unavailableProduct = $this->product(1);
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('rollBack');
        $connection->method('isTransactionActive')->willReturn(true);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::exactly(2))
            ->method('find')
            ->willReturnCallback(static function (string $class, int $id, int $lockMode) use (
                $availableProduct,
                $unavailableProduct
            ): ?Produit {
                self::assertSame(Produit::class, $class);
                self::assertSame(LockMode::PESSIMISTIC_WRITE, $lockMode);

                return [1 => $availableProduct, 2 => $unavailableProduct][$id] ?? null;
            });
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $session = $this->createMock(SessionInterface::class);
        $session->method('get')->with('panier', [])->willReturn([
            2 => ['quantite' => 2],
            1 => ['quantite' => 2],
        ]);
        $session->expects(self::never())->method('set');

        $user = new User();
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn($user);
        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn($token);
        $container = new ContainerBuilder();
        $container->set('security.token_storage', $tokenStorage);

        $controller = new CommandesController();
        $controller->setContainer($container);

        $response = $controller->commander(
            $this->jsonRequest(['adresseCommande' => '123 Main Street']),
            $session,
            $entityManager,
            $this->createMock(NotificationService::class),
            $this->createMock(CartTrackingService::class),
            $this->createMock(LoggerInterface::class)
        );

        self::assertSame(409, $response->getStatusCode());
        self::assertFalse(json_decode($response->getContent(), true)['success']);
        self::assertSame(5, $availableProduct->getQuantiteProduit());
        self::assertSame(1, $unavailableProduct->getQuantiteProduit());
    }

    public function testSuccessfulCheckoutCommitsBeforeSendingStockNotifications(): void
    {
        $seller = new User();
        $product = $this->product(2)->setIdVendeur($seller);
        $committed = false;
        $purchaseNotificationPersisted = false;
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->expects(self::once())->method('commit')->willReturnCallback(
            static function () use (&$committed, &$purchaseNotificationPersisted): void {
                self::assertTrue($purchaseNotificationPersisted);
                $committed = true;
            }
        );

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->expects(self::once())
            ->method('find')
            ->with(Produit::class, 1, LockMode::PESSIMISTIC_WRITE)
            ->willReturn($product);
        $entityManager->expects(self::exactly(4))
            ->method('persist')
            ->willReturnCallback(static function (object $entity) use (&$purchaseNotificationPersisted, $seller): void {
                if (!$entity instanceof Notification) {
                    return;
                }

                self::assertSame($seller, $entity->getUser());
                self::assertSame(Notification::EVENT_PURCHASE_CREATED, $entity->getEventType());
                self::assertSame(Notification::CATEGORY_MARKETPLACE, $entity->getCategory());
                self::assertSame(Notification::SEVERITY_MEDIUM, $entity->getSeverity());
                self::assertStringContainsString('Tomato', $entity->getMessage());
                $purchaseNotificationPersisted = true;
            });
        $entityManager->expects(self::once())->method('flush');

        $session = $this->createMock(SessionInterface::class);
        $session->method('get')->with('panier', [])->willReturn([
            1 => ['quantite' => 2],
        ]);
        $session->expects(self::once())->method('set')->with('panier', []);

        $notificationService = $this->createMock(NotificationService::class);
        $cartTrackingService = $this->createMock(CartTrackingService::class);
        $cartTrackingService->expects(self::once())
            ->method('synchronize')
            ->with(self::isInstanceOf(User::class), [], false);
        $notificationService->expects(self::once())
            ->method('notifyVendeurStockEpuise')
            ->with($product)
            ->willReturnCallback(static function () use (&$committed): void {
                self::assertTrue($committed);
            });

        $response = $this->authenticatedController(new User())->commander(
            $this->jsonRequest(['adresseCommande' => '123 Main Street']),
            $session,
            $entityManager,
            $notificationService,
            $cartTrackingService,
            $this->createMock(LoggerInterface::class)
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue(json_decode($response->getContent(), true)['success']);
        self::assertSame(0, $product->getQuantiteProduit());
        self::assertTrue($committed);
    }

    public function testCheckoutReturnsStructuredServerErrorAndKeepsCartWhenPersistenceFails(): void
    {
        $product = $this->product(2);
        $connection = $this->createMock(Connection::class);
        $connection->expects(self::once())->method('beginTransaction');
        $connection->method('isTransactionActive')->willReturn(true);
        $connection->expects(self::once())->method('rollBack');

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getConnection')->willReturn($connection);
        $entityManager->method('find')->willReturn($product);
        $entityManager->expects(self::once())->method('flush')
            ->willThrowException(new \RuntimeException('database unavailable'));

        $session = $this->createMock(SessionInterface::class);
        $session->method('get')->with('panier', [])->willReturn([
            1 => ['quantite' => 1],
        ]);
        $session->expects(self::never())->method('set');

        $notificationService = $this->createMock(NotificationService::class);
        $notificationService->expects(self::never())->method('notifyVendeurStockEpuise');
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('error');

        $response = $this->authenticatedController(new User())->commander(
            $this->jsonRequest(['adresseCommande' => '123 Main Street']),
            $session,
            $entityManager,
            $notificationService,
            $this->createMock(CartTrackingService::class),
            $logger
        );

        self::assertSame(500, $response->getStatusCode());
        self::assertFalse(json_decode($response->getContent(), true)['success']);
    }

    public function testCheckoutReturnsUnauthorizedJsonForAnonymousBuyer(): void
    {
        $controller = $this->authenticatedController(null);
        $session = $this->createMock(SessionInterface::class);
        $session->method('get')->with('panier', [])->willReturn([
            1 => ['quantite' => 1],
        ]);

        $response = $controller->commander(
            $this->jsonRequest(['adresseCommande' => '123 Main Street']),
            $session,
            $this->createMock(EntityManagerInterface::class),
            $this->createMock(NotificationService::class),
            $this->createMock(CartTrackingService::class),
            $this->createMock(LoggerInterface::class)
        );

        self::assertSame(401, $response->getStatusCode());
        self::assertSame(
            'Connectez-vous pour passer une commande.',
            json_decode($response->getContent(), true)['message']
        );
    }

    private function product(int $stock): Produit
    {
        return (new Produit())
            ->setNomProduit('Tomato')
            ->setPrixUnitaire(3.5)
            ->setQuantiteProduit($stock);
    }

    private function entityManagerReturning(Produit $product): EntityManagerInterface
    {
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('find')->with(1)->willReturn($product);

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->with(Produit::class)
            ->willReturn($repository);

        return $entityManager;
    }

    private function authenticatedController(?User $user): CommandesController
    {
        $token = $user === null ? null : $this->createMock(TokenInterface::class);
        if ($token !== null) {
            $token->method('getUser')->willReturn($user);
        }

        $tokenStorage = $this->createMock(TokenStorageInterface::class);
        $tokenStorage->method('getToken')->willReturn($token);
        $container = new ContainerBuilder();
        $container->set('security.token_storage', $tokenStorage);

        $controller = new CommandesController();
        $controller->setContainer($container);

        return $controller;
    }

    private function jsonRequest(array $data): Request
    {
        return Request::create(
            '/',
            'POST',
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            json_encode($data, JSON_THROW_ON_ERROR)
        );
    }
}
