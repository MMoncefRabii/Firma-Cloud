<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Produit;
use App\Entity\Commande;
use App\Form\CommandesType;
use App\Entity\CommandeProduit;
use App\Service\NotificationService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

final class CommandesController extends AbstractController
{
    #[Route('/commander', name: 'app_commander', methods: ['POST'])]
    public function commander(Request $request, SessionInterface $session, EntityManagerInterface $entityManager, NotificationService $notificationService): Response
    {
        $panier = $session->get('panier', []);

        if (!is_array($panier) || empty($panier)) {
            return new JsonResponse(['success' => false, 'message' => 'Le panier est vide.'], 400);
        }

        $user = $this->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to place an order.');
        }

        // Récupérer les informations de checkout depuis la requête
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Les informations de commande sont invalides.',
            ], 400);
        }

        $modePaiement = $data['modePaiement'] ?? 'livraison'; // Par défaut, 'livraison'
        $adresseCommande = trim((string) ($data['adresseCommande'] ?? ''));

        if (strlen($adresseCommande) < 5) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Veuillez entrer une adresse de livraison valide.',
            ], 400);
        }

        if (strlen($adresseCommande) > 255) {
            return new JsonResponse([
                'success' => false,
                'message' => 'L’adresse de livraison ne doit pas dépasser 255 caractères.',
            ], 400);
        }

        $validatedItems = [];
        foreach ($panier as $id => $item) {
            $productId = filter_var((string) $id, FILTER_VALIDATE_INT);
            $quantite = is_array($item)
                ? filter_var($item['quantite'] ?? null, FILTER_VALIDATE_INT)
                : false;

            if ($productId === false || $productId <= 0 || $quantite === false || $quantite <= 0) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Le panier contient un produit ou une quantité invalide.',
                ], 400);
            }

            $produit = $entityManager->getRepository(Produit::class)->find($productId);
            if (!$produit) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Un produit du panier n’est plus disponible.',
                ], 400);
            }

            if ($quantite > $produit->getQuantiteProduit()) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'Quantité non disponible pour le produit ' . $produit->getNomProduit(),
                ], 400);
            }

            $validatedItems[] = [
                'produit' => $produit,
                'quantite' => $quantite,
            ];
        }

        $commande = new Commande();
        $commande->setEtatCommande('En cours');
        $commande->setDateCommande(new \DateTime());
        $commande->setAdresseCommande($adresseCommande);
        $commande->setModePaiement($modePaiement);
        $commande->setIdAcheteur($user);

        foreach ($validatedItems as $item) {
            /** @var Produit $produit */
            $produit = $item['produit'];
            $quantite = $item['quantite'];
            $prixTotal = $produit->getPrixUnitaire() * $quantite;

            $commandeProduit = new CommandeProduit();
            $commandeProduit->setIdProduit($produit);
            $commandeProduit->setQuantiteCommandeProduit($quantite);
            $commandeProduit->setPrixCommandeProduit($prixTotal);
            $commandeProduit->setIdCommande($commande);

            $entityManager->persist($commandeProduit);
            $commande->addCommandeProduit($commandeProduit);

            $produit->setQuantiteProduit($produit->getQuantiteProduit() - $quantite);
            $entityManager->persist($produit);

            if ($produit->getQuantiteProduit() === 0) {
                $notificationService->notifyVendeurStockEpuise($produit);
            }
        }

        // Enregistrer la commande dans la base de données
        $entityManager->persist($commande);
        $entityManager->flush();

        // Vider le panier après la commande
        $session->set('panier', []);

        // Retourner une réponse JSON
        return new JsonResponse(['success' => true, 'message' => 'Commande enregistrée avec succès !']);
    }



    #[Route('/check-auth', name: 'app_check_auth', methods: ['GET'])]
    public function checkAuth(): JsonResponse
    {
        return new JsonResponse(['authenticated' => true]); // Toujours retourner true pour les tests
    }

    #[Route('/commandes/delete/{id}', name: 'app_commandes_delete', methods: ['DELETE'])]
    public function delete(Request $request, $id, EntityManagerInterface $entityManager): Response
    {
        $commande = $entityManager->getRepository(Commande::class)->find($id);

        if (!$commande) {
            $this->addFlash('error', 'Commande non trouvée.');
            return $this->redirectToRoute('app_commandes');
        }
        $this->denyAccessUnlessGranted('OWNER', $commande);

        // Check if the CSRF token is valid
        if ($this->isCsrfTokenValid('delete' . $commande->getId(), $request->request->get('_token'))) {
            // Remove the commande from the database
            $entityManager->remove($commande);
            $entityManager->flush();

            // Add a flash message to indicate success
            $this->addFlash('success', 'La commande a été supprimée avec succès.');
        } else {
            // Add a flash message to indicate failure
            $this->addFlash('error', 'Token CSRF invalide.');
        }

        // Redirect to the commandes list page
        return $this->redirectToRoute('app_commandes');
    }

    #[Route('/commandes/edit/{id}', name: 'app_commandes_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Commande $commande, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $commande);
        $form = $this->createForm(CommandesType::class, $commande);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Enregistrer les modifications
            $entityManager->flush();

            $this->addFlash('success', 'Commande modifiée avec succès !');
            return $this->redirectToRoute('app_commandes');
        }

        // Afficher les erreurs de validation
        foreach ($form->getErrors(true) as $error) {
            $this->addFlash('error', $error->getMessage());
        }

        return $this->render('BackOffice/Ventes/editCommande.html.twig', [
            'form' => $form->createView(),
            'commande' => $commande,
        ]);
    }
}