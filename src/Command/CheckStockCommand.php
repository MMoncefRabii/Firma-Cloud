<?php

namespace App\Command; // Namespace correct

use App\Entity\Produit;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:check-stock',
    description: 'Vérifie les produits en rupture de stock et envoie des notifications.',
)]
class CheckStockCommand extends Command
{
    private $entityManager;
    private $notificationService;

    public function __construct(EntityManagerInterface $entityManager, NotificationService $notificationService)
    {
        $this->entityManager = $entityManager;
        $this->notificationService = $notificationService;

        parent::__construct();
    }

    protected function execute(InputInterface $_input, OutputInterface $output): int
    {
        unset($_input);
        $produits = $this->entityManager->getRepository(Produit::class)->findAll();

        foreach ($produits as $produit) {
            if ($produit->getQuantiteProduit() <= 0) {
                $this->notificationService->notifyVendeurStockEpuise($produit);
                $output->writeln('Notification envoyée pour le produit : ' . $produit->getNomProduit());
            }
        }

        $output->writeln('Vérification des stocks terminée.');

        return Command::SUCCESS;
    }
}