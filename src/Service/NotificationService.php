<?php

namespace App\Service;

use App\Entity\Produit;
use Symfony\Component\Mime\Email;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Mailer\MailerInterface;

class NotificationService
{
    private $mailer;
    private $entityManager;

    public function __construct(MailerInterface $mailer, EntityManagerInterface $entityManager)
    {
        $this->mailer = $mailer;
        $this->entityManager = $entityManager;
    }

    public function notifyVendeurStockEpuise(Produit $produit): void
    {
        $vendeur = $produit->getIdVendeur();

        if ($vendeur) {
            $email = (new Email())
                ->from('no-reply@yourstore.com')
                ->to($vendeur->getEmail())
                ->subject('Rupture de stock pour le produit ' . $produit->getNomProduit())
                ->text('Le produit ' . $produit->getNomProduit() . ' est en rupture de stock. Veuillez mettre à jour la quantité.');

            $this->mailer->send($email);
        }
    }
    // Exemple dans un contrôleur ou service
public function updateProductQuantity(Produit $produit, int $newQuantity, EntityManagerInterface $entityManager, NotificationService $notificationService): void
{
    $produit->setQuantiteProduit($newQuantity);

    // Vérifier si la quantité est épuisée
    if ($newQuantity <= 0) {
        $notificationService->notifyVendeurStockEpuise($produit);
    }

    $entityManager->flush();
}

    
}