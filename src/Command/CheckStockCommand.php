<?php

namespace App\Command; // Namespace correct

use App\Entity\Produit;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class CheckStockCommand extends Command // Nom de la classe correct
{
    protected static $defaultName = 'app:check-stock';

    private $entityManager;
    private $notificationService;

    public function __construct(EntityManagerInterface $entityManager, NotificationService $notificationService)
    {
        $this->entityManager = $entityManager;
        $this->notificationService = $notificationService;

        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Vérifie les produits en rupture de stock et envoie des notifications.')
            ->setHelp('Cette commande vérifie tous les produits en base de données et envoie une notification pour ceux en rupture de stock.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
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