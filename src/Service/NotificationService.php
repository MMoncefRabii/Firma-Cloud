<?php

namespace App\Service;

use App\Entity\Notification;
use App\Entity\Produit;
use Symfony\Component\Mime\Email;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;
use Psr\Log\LoggerInterface;

class NotificationService
{
    private $mailer;
    private $entityManager;

    public function __construct(
        MailerInterface $mailer,
        EntityManagerInterface $entityManager,
        private readonly LoggerInterface $logger,
    )
    {
        $this->mailer = $mailer;
        $this->entityManager = $entityManager;
    }

    public function notifyVendeurStockEpuise(Produit $produit): void
    {
        $vendeur = $produit->getIdVendeur();

        if ($vendeur && ($produit->getQuantiteProduit() ?? 0) <= 0) {
            if (!$produit->isStockZeroNotified()) {
                $notification = (new Notification())
                    ->setUser($vendeur)
                    ->setProduct($produit)
                    ->setMessage('Le produit « ' . $produit->getNomProduit() . ' » est en rupture de stock.')
                    ->setCreatedAt(new \DateTimeImmutable())
                    ->setViewed(false)
                    ->setEventType(Notification::EVENT_STOCK_EXHAUSTED)
                    ->setCategory(Notification::CATEGORY_MARKETPLACE)
                    ->setSeverity(Notification::SEVERITY_CRITICAL);

                $produit->setStockZeroNotified(true);
                $this->entityManager->persist($notification);
                $this->entityManager->flush();
            }

            $email = (new Email())
                ->from('no-reply@yourstore.com')
                ->to($vendeur->getEmail())
                ->subject('Rupture de stock pour le produit ' . $produit->getNomProduit())
                ->text('Le produit ' . $produit->getNomProduit() . ' est en rupture de stock. Veuillez mettre à jour la quantité.');

            try {
                $this->mailer->send($email);
            } catch (\Throwable $exception) {
                $this->logger->error('Product stock notification could not be queued.', [
                    'product_id' => $produit->getId(),
                    'exception_class' => $exception::class,
                ]);

                throw $exception;
            }
        }
    }
    public function updateProductQuantity(Produit $produit, int $newQuantity, EntityManagerInterface $entityManager): void
    {
        $produit->setQuantiteProduit($newQuantity);
        $entityManager->flush();

        if ($newQuantity <= 0) {
            $this->notifyVendeurStockEpuise($produit);
        }
    }

    
}