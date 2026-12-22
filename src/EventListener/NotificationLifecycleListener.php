<?php

namespace App\EventListener;

use App\Entity\CartItem;
use App\Entity\Commande;
use App\Entity\CommandeProduit;
use App\Entity\Equipements;
use App\Entity\Notification;
use App\Entity\Produit;
use App\Entity\Reservations;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Symfony\Bundle\SecurityBundle\Security;

#[AsDoctrineListener(event: Events::onFlush)]
final class NotificationLifecycleListener
{
    public function __construct(private readonly Security $security)
    {
    }

    public function onFlush(OnFlushEventArgs $event): void
    {
        $actor = $this->security->getUser();
        $entityManager = $event->getObjectManager();
        if (!$entityManager instanceof EntityManagerInterface) {
            return;
        }

        $unitOfWork = $entityManager->getUnitOfWork();
        $operations = [
            [$unitOfWork->getScheduledEntityInsertions(), Notification::EVENT_RECORD_CREATED, 'created'],
            [$unitOfWork->getScheduledEntityUpdates(), Notification::EVENT_RECORD_UPDATED, 'updated'],
            [$unitOfWork->getScheduledEntityDeletions(), Notification::EVENT_RECORD_DELETED, 'deleted'],
        ];

        foreach ($operations as [$entities, $eventType, $verb]) {
            foreach ($entities as $entity) {
                if (
                    !$actor instanceof User
                    || $entity instanceof Notification
                    || !$this->shouldNotifyActor($actor, $entity)
                ) {
                    continue;
                }

                $notification = (new Notification())
                    ->setUser($actor)
                    ->setMessage(sprintf('%s %s.', $this->describeEntity($entity), $verb))
                    ->setCreatedAt(new \DateTimeImmutable())
                    ->setViewed(false)
                    ->setEventType($eventType)
                    ->setCategory($this->categoryFor($entity))
                    ->setSeverity(Notification::SEVERITY_LOW);

                $entityManager->persist($notification);
                $unitOfWork->computeChangeSet(
                    $entityManager->getClassMetadata(Notification::class),
                    $notification
                );
            }
        }

        $scheduledCartItems = [];
        foreach (array_merge(
            $unitOfWork->getScheduledEntityInsertions(),
            $unitOfWork->getScheduledEntityUpdates()
        ) as $entity) {
            if ($entity instanceof CartItem) {
                $scheduledCartItems[spl_object_id($entity)] = $entity;
            }
        }

        $deletedCartItems = [];
        foreach ($unitOfWork->getScheduledEntityDeletions() as $entity) {
            if ($entity instanceof CartItem) {
                $deletedCartItems[spl_object_id($entity)] = true;
            }
        }

        foreach ($unitOfWork->getScheduledEntityInsertions() as $entity) {
            if ($entity instanceof Produit) {
                $this->handleProductStock($entityManager, $entity, true, $scheduledCartItems, $deletedCartItems);
            }
        }

        foreach ($unitOfWork->getScheduledEntityUpdates() as $entity) {
            if ($entity instanceof Produit) {
                $this->handleProductStock($entityManager, $entity, false, $scheduledCartItems, $deletedCartItems);
            }
        }

        foreach ($scheduledCartItems as $cartItem) {
            if (!isset($deletedCartItems[spl_object_id($cartItem)])) {
                $this->handleCartItemStock($entityManager, $cartItem);
            }
        }
    }

    private function shouldNotifyActor(User $actor, object $entity): bool
    {
        if ($entity instanceof Reservations) {
            return $entity->getUser() === $actor
                || $entity->getEquipement()?->getIdUserP() === $actor;
        }

        return true;
    }

    private function describeEntity(object $entity): string
    {
        $entityName = (new \ReflectionClass($entity))->getShortName();
        foreach (['getName', 'getNomProduit', 'getNomCollaborateur', 'getNom'] as $getter) {
            if (!method_exists($entity, $getter)) {
                continue;
            }

            $label = $entity->$getter();
            if (is_string($label) && trim($label) !== '') {
                return sprintf('%s « %s »', $entityName, $label);
            }
        }

        return $entityName;
    }

    private function categoryFor(object $entity): string
    {
        return match (true) {
            $entity instanceof Reservations => Notification::CATEGORY_RESERVATION,
            $entity instanceof Equipements => Notification::CATEGORY_EQUIPMENT,
            $entity instanceof Produit,
            $entity instanceof Commande,
            $entity instanceof CommandeProduit,
            $entity instanceof CartItem => Notification::CATEGORY_MARKETPLACE,
            default => Notification::CATEGORY_GENERAL,
        };
    }

    /**
     * @param array<int, CartItem> $scheduledCartItems
     * @param array<int, bool> $deletedCartItems
     */
    private function handleProductStock(
        EntityManagerInterface $entityManager,
        Produit $product,
        bool $isNew,
        array &$scheduledCartItems,
        array $deletedCartItems
    ): void {
        $unitOfWork = $entityManager->getUnitOfWork();
        $quantity = $product->getQuantiteProduit() ?? 0;
        $stockChanged = $isNew || array_key_exists(
            'quantiteProduit',
            $unitOfWork->getEntityChangeSet($product)
        );

        if ($stockChanged && $quantity <= 0 && !$product->isStockZeroNotified() && $product->getIdVendeur() !== null) {
            $this->createStockNotification(
                $entityManager,
                $product->getIdVendeur(),
                $product,
                'Le produit « ' . $product->getNomProduit() . ' » est en rupture de stock.',
                Notification::EVENT_STOCK_EXHAUSTED,
                Notification::SEVERITY_CRITICAL
            );
            $product->setStockZeroNotified(true);
            $unitOfWork->computeChangeSet($entityManager->getClassMetadata(Produit::class), $product);
        } elseif ($stockChanged && $quantity > 0 && $product->isStockZeroNotified()) {
            $product->setStockZeroNotified(false);
            $unitOfWork->computeChangeSet($entityManager->getClassMetadata(Produit::class), $product);
        }

        $productId = $product->getId();
        if (!$stockChanged || $productId === null) {
            return;
        }

        $connection = $entityManager->getConnection();
        $cartItemIds = $connection->fetchFirstColumn(
            'SELECT id FROM cart_item WHERE product_id = ?',
            [$productId]
        );
        foreach ($cartItemIds as $cartItemId) {
            $cartItem = $entityManager->find(CartItem::class, (int) $cartItemId);
            if ($cartItem instanceof CartItem) {
                $scheduledCartItems[spl_object_id($cartItem)] = $cartItem;
            }
        }

        foreach ($scheduledCartItems as $cartItem) {
            if ($cartItem->getProduct() === $product && !isset($deletedCartItems[spl_object_id($cartItem)])) {
                $this->handleCartItemStock($entityManager, $cartItem);
            }
        }
    }

    private function handleCartItemStock(EntityManagerInterface $entityManager, CartItem $cartItem): void
    {
        $product = $cartItem->getProduct();
        $user = $cartItem->getUser();
        if ($product === null || $user === null) {
            return;
        }

        $available = $product->getQuantiteProduit() ?? 0;
        $shouldNotify = $available > 0 && $available <= $cartItem->getQuantity();
        if ($shouldNotify && !$cartItem->isLowStockNotified()) {
            $this->createStockNotification(
                $entityManager,
                $user,
                $product,
                sprintf(
                    'Stock bas pour « %s » : il reste %d, et %d sont dans votre panier.',
                    $product->getNomProduit(),
                    $available,
                    $cartItem->getQuantity()
                ),
                Notification::EVENT_STOCK_CART_THRESHOLD,
                Notification::SEVERITY_MEDIUM
            );
            $cartItem->setLowStockNotified(true);
            $entityManager->getUnitOfWork()->computeChangeSet(
                $entityManager->getClassMetadata(CartItem::class),
                $cartItem
            );
        } elseif (!$shouldNotify && $cartItem->isLowStockNotified()) {
            $cartItem->setLowStockNotified(false);
            $entityManager->getUnitOfWork()->computeChangeSet(
                $entityManager->getClassMetadata(CartItem::class),
                $cartItem
            );
        }
    }

    private function createStockNotification(
        EntityManagerInterface $entityManager,
        User $recipient,
        Produit $product,
        string $message,
        string $eventType,
        string $severity
    ): void {
        $notification = (new Notification())
            ->setUser($recipient)
            ->setProduct($product)
            ->setMessage($message)
            ->setCreatedAt(new \DateTimeImmutable())
            ->setViewed(false)
            ->setEventType($eventType)
            ->setCategory(Notification::CATEGORY_MARKETPLACE)
            ->setSeverity($severity);

        $entityManager->persist($notification);
        $entityManager->getUnitOfWork()->computeChangeSet(
            $entityManager->getClassMetadata(Notification::class),
            $notification
        );
    }
}
