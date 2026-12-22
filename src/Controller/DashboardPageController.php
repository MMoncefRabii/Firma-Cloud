<?php

namespace App\Controller;

use App\Repository\CommandeRepository;
use Doctrine\ORM\EntityManagerInterface;
use App\Repository\CommandeProduitRepository;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Produit; // N'oubliez pas d'importer l'entité Produit
use Symfony\Bundle\SecurityBundle\Security;

//
use App\Repository\TaskRepository;
use App\Repository\EmployesRepository;
use App\Repository\ProjectRepository;
//


#[IsGranted('ROLE_USER')]
final class DashboardPageController extends AbstractController
{
    #[Route('/dashboard', name: 'DashboardPage')]
    public function index(): Response
    {
        return $this->render('basebackoffice.html.twig', [
            'controller_name' => 'DashboardPageController',
        ]);
    }

    
    

    
    
   
   
    
    #Commandes #
    #[Route('/commandes', name: 'app_commandes')]
    #[IsGranted('ROLE_ADMIN')]
public function commande(EntityManagerInterface $entityManager, CommandeRepository $commandeRepository): Response
{
    // Récupérer toutes les commandes avec les informations de l'utilisateur
    $commandes = $commandeRepository->findAllWithUser();

    // Passer les commandes au template
    return $this->render('BackOffice/Ventes/Commandes.html.twig', [
        'commandes' => $commandes,
    ]);
}
    # Produits #
   #[Route('/produits', name: 'ProduitsPage')]
public function ProduitsPage(EntityManagerInterface $entityManager, Security $security): Response
{
    $user = $security->getUser(); // Récupère l'utilisateur connecté

    if (!$user) {
        throw $this->createAccessDeniedException('Vous devez être connecté pour voir vos produits.');
    }

    // Récupère les produits du vendeur connecté
    $produits = $entityManager->getRepository(Produit::class)->findBy([
        'idVendeur' => $user
    ]);

    return $this->render('BackOffice/Ventes/Produits.html.twig', [
        'controller_name' => 'DashboardPageController',
        'produits' => $produits,
    ]);
}
       


        
        #[Route('/dashboards', name: 'app_dashboard')]
        #[IsGranted('ROLE_ADMIN')]
        public function dash(
            CommandeRepository $commandeRepository,
            CommandeProduitRepository $commandeProduitRepository,
        ): Response {
            // Récupérer les données
            $salesStatistics = $commandeRepository->getSalesStatistics('month');
            $popularProducts = $commandeProduitRepository->getPopularProducts();
            $mostPurchasedProducts = $commandeProduitRepository->getMostPurchasedProducts();
            $revenueByCategory = $commandeRepository->getRevenueByCategory();
            $conversionRate = $commandeRepository->getConversionRate();
        
            return $this->render('BackOffice/Ventes/dashboardProduit.html.twig', [
                'salesStatistics' => $salesStatistics,
                'popularProducts' => $popularProducts,
                'mostPurchasedProducts' => $mostPurchasedProducts,
                'revenueByCategory' => $revenueByCategory,
                'conversionRate' => $conversionRate,
            ]);
        }

}
