<?php

namespace App\Tests\Controller;

use App\Controller\CommandesController;
use App\Controller\ProduitsController;
use App\Entity\Produit;
use App\Entity\User;
use App\Service\NotificationService;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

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

        $response = (new ProduitsController())->ajouterAuPanier(
            $this->jsonRequest(['id' => 1, 'quantite' => 3]),
            $session,
            $this->entityManagerReturning($product)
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

        $response = (new ProduitsController())->ajouterAuPanier(
            $this->jsonRequest(['id' => 1, 'quantite' => 2]),
            $session,
            $this->entityManagerReturning($product)
        );

        self::assertSame(200, $response->getStatusCode());
        self::assertTrue(json_decode($response->getContent(), true)['success']);
    }

    public function testCartUpdateRejectsAQuantityAboveAvailableStock(): void
    {
        $product = $this->product(3);
        $session = $this->createMock(SessionInterface::class);
        $session->expects(self::never())->method('set');

        $response = (new ProduitsController())->mettreAJourPanier(
            $this->jsonRequest(['id' => 1, 'quantite' => 4]),
            $session,
            $this->entityManagerReturning($product)
        );

        self::assertSame(400, $response->getStatusCode());
        self::assertFalse(json_decode($response->getContent(), true)['success']);
    }

    public function testCheckoutValidatesEveryCartLineBeforeChangingStockOrPersisting(): void
    {
        $availableProduct = $this->product(5);
        $unavailableProduct = $this->product(1);
        $repository = $this->createMock(EntityRepository::class);
        $repository->method('find')->willReturnCallback(
            static fn (int $id): ?Produit => [1 => $availableProduct, 2 => $unavailableProduct][$id] ?? null
        );

        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('getRepository')
            ->with(Produit::class)
            ->willReturn($repository);
        $entityManager->expects(self::never())->method('persist');
        $entityManager->expects(self::never())->method('flush');

        $session = $this->createMock(SessionInterface::class);
        $session->method('get')->with('panier', [])->willReturn([
            1 => ['quantite' => 2],
            2 => ['quantite' => 2],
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
            $this->createMock(NotificationService::class)
        );

        self::assertSame(400, $response->getStatusCode());
        self::assertFalse(json_decode($response->getContent(), true)['success']);
        self::assertSame(5, $availableProduct->getQuantiteProduit());
        self::assertSame(1, $unavailableProduct->getQuantiteProduit());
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
