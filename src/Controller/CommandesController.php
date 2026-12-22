<?php

namespace App\Controller;

use App\Entity\User;
use App\Entity\Produit;
use App\Entity\Commande;
use App\Entity\Notification;
use App\Form\CommandesType;
use App\Entity\CommandeProduit;
use App\Service\NotificationService;
use App\Service\CartTrackingService;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\DBAL\LockMode;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CommandesController extends AbstractController
{
    #[Route('/commander', name: 'app_commander', methods: ['POST'])]
    public function commander(
        Request $request,
        SessionInterface $session,
        EntityManagerInterface $entityManager,
        NotificationService $notificationService,
        CartTrackingService $cartTrackingService,
        LoggerInterface $logger
    ): Response
    {
        $user = $this->getUser();
        if (!$user instanceof User) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Connectez-vous pour passer une commande.',
            ], 401);
        }

        $panier = $session->get('panier', []);

        if (!is_array($panier) || empty($panier)) {
            return new JsonResponse(['success' => false, 'message' => 'Le panier est vide.'], 400);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Les informations de commande sont invalides.',
            ], 400);
        }

        $modePaiement = $data['modePaiement'] ?? 'livraison';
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

        if (!in_array($modePaiement, ['livraison', 'carte'], true)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Le mode de paiement sélectionné est invalide.',
            ], 400);
        }

        $requestedQuantities = [];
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

            if (($requestedQuantities[$productId] ?? 0) > PHP_INT_MAX - $quantite) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'La quantité totale du panier est invalide.',
                ], 400);
            }

            $requestedQuantities[$productId] = ($requestedQuantities[$productId] ?? 0) + $quantite;
        }

        ksort($requestedQuantities, SORT_NUMERIC);

        $connection = $entityManager->getConnection();
        $lockedItems = [];
        $outOfStockProducts = [];

        try {
            $connection->beginTransaction();

            foreach ($requestedQuantities as $productId => $quantite) {
                $produit = $entityManager->find(
                    Produit::class,
                    $productId,
                    LockMode::PESSIMISTIC_WRITE
                );

                if (!$produit instanceof Produit) {
                    $connection->rollBack();

                    return new JsonResponse([
                        'success' => false,
                        'message' => 'Un produit du panier n’est plus disponible. Retirez-le puis réessayez.',
                        'productId' => $productId,
                        'stockAvailable' => 0,
                    ], 409);
                }

                if ($quantite > $produit->getQuantiteProduit()) {
                    $stockAvailable = max(0, (int) $produit->getQuantiteProduit());
                    $connection->rollBack();

                    return new JsonResponse([
                        'success' => false,
                        'message' => sprintf(
                            'Stock insuffisant pour %s. Disponible : %d, demandé : %d.',
                            $produit->getNomProduit(),
                            $stockAvailable,
                            $quantite
                        ),
                        'productId' => $productId,
                        'stockAvailable' => $stockAvailable,
                    ], 409);
                }

                $lockedItems[] = [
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

            foreach ($lockedItems as $item) {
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
                    $outOfStockProducts[] = $produit;
                }

                $vendeur = $produit->getIdVendeur();
                if ($vendeur !== null) {
                    $notification = new Notification();
                    $notification->setUser($vendeur)
                        ->setMessage(sprintf(
                            'Nouvelle commande reçue pour « %s » (quantité : %d).',
                            $produit->getNomProduit(),
                            $quantite
                        ))
                        ->setCreatedAt(new \DateTimeImmutable())
                        ->setViewed(false)
                        ->setEventType(Notification::EVENT_PURCHASE_CREATED)
                        ->setCategory(Notification::CATEGORY_MARKETPLACE)
                        ->setSeverity(Notification::SEVERITY_MEDIUM)
                        ->setProduct($produit);

                    $entityManager->persist($notification);
                }
            }

            $cartTrackingService->synchronize($user, [], false);
            $entityManager->persist($commande);
            $entityManager->flush();
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->isTransactionActive()) {
                $connection->rollBack();
            }

            $logger->error('Order checkout failed.', [
                'exception' => $exception,
                'buyerId' => $user->getId(),
            ]);

            return new JsonResponse([
                'success' => false,
                'message' => 'La commande n’a pas pu être enregistrée. Veuillez réessayer.',
            ], 500);
        }

        $notificationWarnings = [];
        foreach ($outOfStockProducts as $produit) {
            try {
                $notificationService->notifyVendeurStockEpuise($produit);
            } catch (\Throwable $exception) {
                $logger->error('Failed to send a product stock notification after checkout.', [
                    'exception_class' => $exception::class,
                    'productId' => $produit->getId(),
                ]);
                $notificationWarnings[] = sprintf(
                    'La commande est enregistrée, mais la notification de stock pour « %s » n’a pas pu être envoyée.',
                    $produit->getNomProduit()
                );
            }
        }

        $session->set('panier', []);

        return new JsonResponse([
            'success' => true,
            'message' => 'Commande enregistrée avec succès !',
            'warnings' => $notificationWarnings,
        ]);
    }



    #[Route('/check-auth', name: 'app_check_auth', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function checkAuth(): JsonResponse
    {
        return new JsonResponse(['authenticated' => true]); // Toujours retourner true pour les tests
    }

    #[Route('/commandes/delete/{id}', name: 'app_commandes_delete', methods: ['DELETE'])]
    #[IsGranted('ROLE_ADMIN')]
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
    #[IsGranted('ROLE_ADMIN')]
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