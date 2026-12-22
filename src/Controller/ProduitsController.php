<?php
namespace App\Controller;

use App\Entity\User;
use App\Entity\Produit;
use App\Form\ProduitsType;
use Symfony\Component\Mime\Email;
use App\Service\NotificationService;
use App\Service\CartTrackingService;
use App\Service\ProductImageProcessor;
use App\Service\ProductImageStorage;
use App\Service\InvalidProductImageException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\Security\Http\Attribute\IsGranted;


//lina***********************************************************
use App\Entity\Productions;
use App\Form\ProduitProductionType;
use App\Repository\ProductionsRepository;
//lina***********************************************************


final class ProduitsController extends AbstractController
{
    #[Route('/app_produits', name: 'app_produits')]
    #[IsGranted('ROLE_USER')]
    public function index(EntityManagerInterface $entityManager): Response
    {
        // Récupérer tous les produits depuis la base de données
        $produits = $entityManager->getRepository(Produit::class)->findAll();

        // Passer les produits au template
        return $this->render('/FrontOffice/produits/Produit.html.twig', [
            'produits' => $produits, 
        ]);
    }

    #[Route('/produits/add', name: 'app_produits_add', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function add(
        Request $request,
        EntityManagerInterface $entityManager,
        Security $security,
        ProductImageProcessor $imageProcessor,
    ): Response
    {
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to add a product.');
        }

        $produit = new Produit();
        $produit->setIdVendeur($user);
    
        $form = $this->createForm(ProduitsType::class, $produit, [
            'validation_groups' => ['create']
        ]);
        $form->handleRequest($request);
    
        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('imageFile')->getData();

            if (!$imageFile instanceof UploadedFile) {
                $form->get('imageFile')->addError(new FormError('Veuillez uploader une image.'));
                $filename = null;
            } else {
                try {
                    $filename = $imageProcessor->processAndStore($imageFile);
                } catch (InvalidProductImageException $exception) {
                    $form->get('imageFile')->addError(new FormError($exception->getMessage()));
                    $filename = null;
                }
            }

            if ($filename !== null) {
                $produit->setImage($filename);
                $entityManager->persist($produit);
                $entityManager->flush();

                $this->addFlash('success', 'Produit ajouté avec succès !');
                return $this->redirectToRoute('ProduitsPage');
            }
        }
    
        if ($form->isSubmitted() && !$form->isValid()) {
            // Récupérer les erreurs
            foreach ($form->getErrors() as $error) {
                // Ajouter le message d'erreur
                $this->addFlash('error', $error->getMessage());
            }
        }
    
        return $this->render('BackOffice/Ventes/addProduit.html.twig', [
            'form' => $form->createView(),
        ]);
    }
   
    

    #[Route('/produits/edit/{id}', name: 'app_produits_edit', methods: ['GET', 'POST'])]
#[IsGranted('ROLE_USER')]
public function edit(
    Request $request,
    Produit $produit,
    EntityManagerInterface $entityManager,
    ValidatorInterface $validator,
    NotificationService $notificationService,
    Security $security,
    ProductImageProcessor $imageProcessor,
    ProductImageStorage $imageStorage,
): Response
{
    $this->denyAccessUnlessGranted('OWNER', $produit);
    $oldImage = $produit->getImage();
    $oldQuantite = $produit->getQuantiteProduit(); // Récupérer l'ancienne quantité

    // Créer le formulaire de modification
    $form = $this->createForm(ProduitsType::class, $produit, [
        'validation_groups' => ['update'],
        'is_edit' => true, // Indiquer que le formulaire est en mode édition
    ]);

    // Traiter la soumission du formulaire
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        // Gérer l'image
        $imageFile = $form->get('imageFile')->getData();

        $filename = null;
        if ($imageFile !== null) {
            if (!$imageFile instanceof UploadedFile) {
                $form->get('imageFile')->addError(new FormError('Veuillez uploader une image valide.'));
            } else {
                try {
                    $filename = $imageProcessor->processAndStore($imageFile);
                } catch (InvalidProductImageException $exception) {
                    $form->get('imageFile')->addError(new FormError($exception->getMessage()));
                }
            }
        }

        if ($imageFile !== null && $filename === null) {
            return $this->render('BackOffice/Ventes/editProduit.html.twig', [
                'form' => $form->createView(),
                'produit' => $produit,
            ]);
        }

        $produit->setImage($filename ?? $oldImage);

        $stockJustReachedZero = $produit->getQuantiteProduit() <= 0 && $oldQuantite > 0;

        $entityManager->flush();

        if ($stockJustReachedZero) {
            try {
                $notificationService->notifyVendeurStockEpuise($produit);
            } catch (\Throwable) {
                $this->addFlash('warning', 'Le produit a été modifié, mais la notification de stock n’a pas pu être envoyée.');
            }
        }

        if (
            $filename !== null
            && $filename !== $oldImage
            && $entityManager->getRepository(Produit::class)->count(['image' => $oldImage]) === 0
        ) {
            $imageStorage->remove($oldImage);
        }

        // Rediriger avec un message de succès
        $this->addFlash('success', 'Le produit a été modifié avec succès.');
        return $this->redirectToRoute('ProduitsPage');
    }

    // Afficher le formulaire d'édition dans le template
    return $this->render('BackOffice/Ventes/editProduit.html.twig', [
        'form' => $form->createView(),
        'produit' => $produit,
    ]);
}


    #[Route('/produits/delete/{id}', name: 'app_produits_delete', methods: ['DELETE', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function delete(
        Request $request,
        int $id,
        ManagerRegistry $doctrine,
        NotificationService $notificationService,
        ProductImageStorage $imageStorage,
    ): Response
    {
        // Vérifier le token CSRF
        $submittedToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('delete' . $id, $submittedToken)) {
            throw $this->createAccessDeniedException('Token CSRF invalide.');
        }

        // Récupérer le produit à supprimer
        $entityManager = $doctrine->getManager();
        $produit = $entityManager->getRepository(Produit::class)->find($id);

        if (!$produit) {
            throw $this->createNotFoundException('Produit non trouvé.');
        }
        $this->denyAccessUnlessGranted('OWNER', $produit);
        $imageKey = $produit->getImage();

        $stockIsEmpty = $produit->getQuantiteProduit() <= 0;
        // Supprimer le produit
        $entityManager->remove($produit);
        $entityManager->flush();

        if ($stockIsEmpty) {
            try {
                $notificationService->notifyVendeurStockEpuise($produit);
            } catch (\Throwable) {
                $this->addFlash('warning', 'Le produit a été supprimé, mais la notification de stock n’a pas pu être envoyée.');
            }
        }

        if ($imageKey !== null && $entityManager->getRepository(Produit::class)->count(['image' => $imageKey]) === 0) {
            $imageStorage->remove($imageKey);
        }

        // Rediriger avec un message de succès
        $this->addFlash('success', 'Le produit a été supprimé avec succès.');
        return $this->redirectToRoute('ProduitsPage');
    }

    #[Route('/app_produits/details/{id}', name: 'app_produits_details')]
    #[IsGranted('ROLE_USER')]
    public function details(int $id, EntityManagerInterface $entityManager): Response
    {
        $produit = $entityManager->getRepository(Produit::class)->find($id);

        if (!$produit) {
            throw $this->createNotFoundException("Produit introuvable !");
        }

        return $this->render('FrontOffice/produits/produitdétails.html.twig', [
            'produit' => $produit,
        ]);
    }

    #[Route('/product-images/{id}', name: 'app_product_image', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function productImage(
        #[MapEntity(id: 'id')] Produit $produit,
        ProductImageStorage $imageStorage,
    ): BinaryFileResponse
    {
        $path = $imageStorage->getExistingPath($produit->getImage());
        if ($path === null) {
            throw $this->createNotFoundException('Product image not found.');
        }

        $etag = hash_file('sha256', $path);
        $lastModified = filemtime($path);
        if ($etag === false || $lastModified === false) {
            throw new \RuntimeException('Unable to read product image metadata.');
        }

        $response = new BinaryFileResponse($path);
        $response->headers->set('Content-Type', 'image/png');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $produit->getImage());
        $response->setPublic();
        $response->setMaxAge(0);
        $response->setSharedMaxAge(3600);
        $response->setEtag($etag);
        $response->setLastModified(new \DateTimeImmutable('@'.$lastModified));

        return $response;
    }

    #[Route('/app_produits/card', name: 'app_produits_card')]
    #[IsGranted('ROLE_USER')]
    public function card(
        SessionInterface $session,
        EntityManagerInterface $entityManager,
        Security $security,
        CartTrackingService $cartTrackingService
    ): Response
    {
        $panier = $session->get('panier', []);
        $user = $security->getUser();
        if ($user instanceof User && is_array($panier)) {
            $cartTrackingService->synchronize($user, $panier);
        }

        $stockAvailability = is_array($panier)
            ? $this->getCartStockAvailability($panier, $entityManager)
            : [];

        return $this->render('FrontOffice/produits/card.html.twig', [
            'stockAvailability' => $stockAvailability,
        ]);
    }

    #[Route('/app_produits/{categorie}', name: 'app_produits_by_categorie')]
    #[IsGranted('ROLE_USER')]
    public function indexByCategorie(EntityManagerInterface $entityManager, string $categorie = null): Response
    {
        // Récupérer les produits par catégorie
        $produits = $entityManager->getRepository(Produit::class)->findBy(['categorieCommande' => $categorie]);

        // Passer les produits au template
        return $this->render('/FrontOffice/produits/Produit.html.twig', [
            'produits' => $produits,
        ]);
    }

    #[Route('/ajouter-au-panier', name: 'app_ajouter_au_panier', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function ajouterAuPanier(
        Request $request,
        SessionInterface $session,
        EntityManagerInterface $entityManager,
        Security $security,
        CartTrackingService $cartTrackingService
    ): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Produit ou quantité invalide.',
            ], 400);
        }

        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $quantite = filter_var($data['quantite'] ?? null, FILTER_VALIDATE_INT);

        if ($id === false || $id <= 0 || $quantite === false || $quantite <= 0) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Produit ou quantité invalide.',
            ], 400);
        }

        $produit = $entityManager->getRepository(Produit::class)->find($id);

        if (!$produit) {
            return new JsonResponse(['success' => false, 'message' => 'Produit non trouvé.'], 404);
        }

        $panier = $session->get('panier', []);
        if (!is_array($panier)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Le panier est invalide. Veuillez le recharger.',
            ], 400);
        }

        if (isset($panier[$id])) {
            $existingQuantity = is_array($panier[$id])
                ? filter_var($panier[$id]['quantite'] ?? null, FILTER_VALIDATE_INT)
                : false;

            if ($existingQuantity === false || $existingQuantity <= 0) {
                return new JsonResponse([
                    'success' => false,
                    'message' => 'La quantité déjà présente dans le panier est invalide.',
                ], 400);
            }
        } else {
            $existingQuantity = 0;
        }

        $combinedQuantity = $existingQuantity + $quantite;
        if ($combinedQuantity > $produit->getQuantiteProduit()) {
            return new JsonResponse([
                'success' => false,
                'message' => sprintf(
                    'Quantité non disponible. Stock disponible : %d, déjà dans le panier : %d.',
                    $produit->getQuantiteProduit(),
                    $existingQuantity
                ),
            ], 400);
        }

        $panier[$id] = [
            'nom' => $produit->getNomProduit(),
            'prix' => $produit->getPrixUnitaire(),
            'quantite' => $combinedQuantity,
        ];

        $session->set('panier', $panier);
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to update a cart.');
        }
        $cartTrackingService->synchronize($user, $panier);

        return new JsonResponse([
            'success' => true,
            'cart' => $panier,
            'stockAvailability' => $this->getCartStockAvailability($panier, $entityManager),
        ]);
    }

    #[Route('/mettre-a-jour-panier', name: 'app_mettre_a_jour_panier', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function mettreAJourPanier(
        Request $request,
        SessionInterface $session,
        EntityManagerInterface $entityManager,
        Security $security,
        CartTrackingService $cartTrackingService
    ): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Produit ou quantité invalide.',
            ], 400);
        }

        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $quantite = filter_var($data['quantite'] ?? null, FILTER_VALIDATE_INT);

        if ($id === false || $id <= 0 || $quantite === false || $quantite < 0) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Produit ou quantité invalide.',
            ], 400);
        }

        $produit = $entityManager->getRepository(Produit::class)->find($id);

        if (!$produit) {
            return new JsonResponse(['success' => false, 'message' => 'Produit non trouvé.'], 404);
        }

        // Vérifier si la quantité demandée est disponible
        if ($quantite > $produit->getQuantiteProduit()) {
            return new JsonResponse([
                'success' => false,
                'message' => sprintf(
                    'Quantité non disponible. Stock disponible : %d.',
                    $produit->getQuantiteProduit()
                ),
                'productId' => $id,
                'stockAvailable' => $produit->getQuantiteProduit(),
            ], 409);
        }

        $panier = $session->get('panier', []);
        if (!is_array($panier)) {
            return new JsonResponse([
                'success' => false,
                'message' => 'Le panier est invalide. Veuillez le recharger.',
            ], 400);
        }

        if (isset($panier[$id])) {
            if ($quantite > 0) {
                $panier[$id]['quantite'] = $quantite;
            } else {
                unset($panier[$id]);
            }
        }

        $session->set('panier', $panier);
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to update a cart.');
        }
        $cartTrackingService->synchronize($user, $panier);

        return new JsonResponse([
            'success' => true,
            'cart' => $panier,
            'stockAvailability' => $this->getCartStockAvailability($panier, $entityManager),
        ]);
    }

    /**
     * @param array<int|string, mixed> $panier
     *
     * @return array<int|string, int>
     */
    private function getCartStockAvailability(array $panier, EntityManagerInterface $entityManager): array
    {
        $availability = [];
        foreach ($panier as $id => $item) {
            $productId = filter_var((string) $id, FILTER_VALIDATE_INT);
            if ($productId === false || $productId <= 0) {
                $availability[$id] = 0;
                continue;
            }

            $produit = $entityManager->getRepository(Produit::class)->find($productId);
            $availability[$id] = $produit === null
                ? 0
                : max(0, (int) $produit->getQuantiteProduit());
        }

        return $availability;
    }

    #[Route('/supprimer-du-panier', name: 'app_supprimer_du_panier', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function supprimerDuPanier(
        Request $request,
        SessionInterface $session,
        EntityManagerInterface $entityManager,
        Security $security,
        CartTrackingService $cartTrackingService
    ): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $id = $data['id'];

        $panier = $session->get('panier', []);

        if (isset($panier[$id])) {
            unset($panier[$id]);
        }

        $session->set('panier', $panier);
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to update a cart.');
        }
        $cartTrackingService->synchronize($user, is_array($panier) ? $panier : []);

        return new JsonResponse([
            'success' => true,
            'cart' => $panier,
            'stockAvailability' => $this->getCartStockAvailability($panier, $entityManager),
        ]);
    }

    #[Route('/verifier-quantite/{id}', name: 'app_verifier_quantite', methods: ['GET'])]
    #[IsGranted('ROLE_USER')]
    public function verifierQuantite(int $id, EntityManagerInterface $entityManager): JsonResponse
    {
        $produit = $entityManager->getRepository(Produit::class)->find($id);

        if (!$produit) {
            return new JsonResponse(['success' => false, 'message' => 'Produit non trouvé.'], 404);
        }

        return new JsonResponse([
            'success' => true,
            'quantiteDisponible' => $produit->getQuantiteProduit(),
        ]);
    }

    #[Route('/test-email', name: 'test_email')]
    #[IsGranted('ROLE_USER')]
    public function testEmail(MailerInterface $mailer, \Psr\Log\LoggerInterface $logger): Response
    {
        $email = (new Email())
            ->from('no-reply@yourstore.com')
            ->to('vendeur@example.com')
            ->subject('Test Email')
            ->text('Ceci est un test d\'envoi d\'e-mail.');

        try {
            $mailer->send($email);
        } catch (\Throwable $exception) {
            $logger->error('Test email could not be queued.', ['exception_class' => $exception::class]);

            return new Response('Email is temporarily unavailable.', Response::HTTP_SERVICE_UNAVAILABLE);
        }

        return new Response('E-mail envoyé !');
    }
    #[Route('/produits/addProduction/{id}', name: 'app_produits_addProduction', methods: ['GET', 'POST'])]
    #[IsGranted('ROLE_USER')]
    public function addProduction(int $id, Request $request, EntityManagerInterface $entityManager, ProductionsRepository $ProdRepo): Response
    {
        // Récupérer la production
        $production = $ProdRepo->find($id);
    
        if (!$production) {
            throw $this->createNotFoundException('Production non trouvée.');
        }
        $this->denyAccessUnlessGranted('OWNER', $production);
    
        // Créer un nouveau produit et pré-remplir avec les valeurs de la production
        $produit = new Produit();
    
        // Extraire la catégorie et le vendeur à partir de la ressource
        $ressource = $production->getRessource();
        if ($ressource) {
            $categorieCommande = $ressource ? $ressource->getTypeRessource() : null;
            $idVendeur = $ressource ? $ressource->getIdUser() : null;
            $produit->setCategorieCommande($categorieCommande);
            $produit->setIdVendeur($idVendeur); 
            
        }
    
        // Créer le formulaire
        $form = $this->createForm(ProduitProductionType::class, $produit);
        $form->handleRequest($request);
    
        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($produit);
            $entityManager->flush();
    
            $this->addFlash('success', 'Produit ajouté avec succès !');
            return $this->redirectToRoute('ProduitsPage');
        }
    
        return $this->render('BackOffice/Ressources_Production/Productions/addProduitFromProduction.html.twig', [
            'form' => $form->createView(),
            'production' => $production,
            'categorieCommande' => $categorieCommande,
            'idVendeur' => $idVendeur,
        ]);
    }
    //lina***********************************************************



}