<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Bundle\SecurityBundle\Security;


//ci-dessous ce que j ai ajoute
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use App\Entity\Ressources;
use App\Entity\User;
use App\Form\RessourceType;
//securite suppression
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Csrf\CsrfToken;

#[IsGranted('ROLE_USER')]
final class RessourcesController extends AbstractController
{
    #[Route('/ressources', name: 'app_ressources')]
    public function index(): Response
    {
        return $this->render('BackOffice/Ressources_Production/Ressources/RessourcesA.html.twig', [
            'controller_name' => 'RessourcesController',
        ]);
    }

    #[Route('/ressources/add', name: 'add_ressources')]
    public function addRessource(Request $request, EntityManagerInterface $entityManager, Security $security): Response
    {
        $ressource = new Ressources();
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to create a resource.');
        }
        $ressource->setIdUser($user); // Associer la ressource à l'utilisateur
    
        $form = $this->createForm(RessourceType::class, $ressource);
    
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            // Gestion de l'upload d'image
            $imageFile = $form->get('image')->getData();
    
            if ($imageFile) {
                $newFilename = uniqid().'.'.$imageFile->guessExtension();
                $imageFile->move(
                    $this->getParameter('uploads_directory'), // Défini dans services.yaml
                    $newFilename
                );
                $ressource->setImage($newFilename); // Stocker le chemin de l'image
            }
    
            $entityManager->persist($ressource);
            $entityManager->flush();
            $this->addFlash('success', 'Ressource ajoutée avec succès!');
    
            // Redirection selon typeRessource
            return $this->redirectToRoute(
                $ressource->getTypeRessource() === 'Animale' ? 'list_ressources_animales' : 'list_ressources_vegetales'
            );
        }
    
        return $this->render('BackOffice/Ressources_Production/Ressources/addRessource.html.twig', [
            'form' => $form->createView(),
        ]);
    }
    
  
    #[Route('/ressources/animales', name: 'list_ressources_animales')]
    public function listRessourcesAnimales(EntityManagerInterface $entityManager, Security $security): Response
    {
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
    
        $ressources = $entityManager->getRepository(Ressources::class)->findBy([
            'typeRessource' => 'Animale',
            'idUser' => $user, // Filtrer par utilisateur
        ]);
    
        return $this->render('BackOffice/Ressources_Production/Ressources/listRessourcesA.html.twig', [
            'ressources' => $ressources,
        ]);
    }
    
    #[Route('/ressources/vegetales', name: 'list_ressources_vegetales')]
    public function listRessourcesVegetales(EntityManagerInterface $entityManager, Security $security): Response
    {
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
    
        $ressources = $entityManager->getRepository(Ressources::class)->findBy([
            'typeRessource' => 'Végétale',
            'idUser' => $user, // Filtrer par utilisateur
        ]);
    
        return $this->render('BackOffice/Ressources_Production/Ressources/listRessourcesV.html.twig', [
            'ressources' => $ressources,
        ]);
    }
    
    #[Route('/ressources/{id}/details', name: 'details_ressources', methods: ['GET'])]
    public function detailsRessources(Ressources $ressource): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $ressource);
        return $this->render('BackOffice/Ressources_Production/Ressources/detailsRessources.html.twig', [
            'ressource' => $ressource,
        ]);
    }
    

    #[Route('/ressources/{id}/edit', name: 'edit_ressources')]
    public function editRessources(Request $request, Ressources $ressource, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $ressource);
        $form = $this->createForm(RessourceType::class, $ressource);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();
            // Redirect selon typeRessource
            if ($ressource->getTypeRessource() === 'Animale') {
                return $this->redirectToRoute('list_ressources_animales');
            } else {
                return $this->redirectToRoute('list_ressources_vegetales');
            }
        }

        return $this->render('BackOffice/Ressources_Production/Ressources/editRessource.html.twig', [
            'form' => $form->createView(),
        ]);
    }
    #[Route('/ressources/{id}/delete', name: 'delete_ressources', methods: ['DELETE'])]
    public function deleteRessources(Request $request, $id, EntityManagerInterface $entityManager): Response
    {
        $ressource = $entityManager->getRepository(Ressources::class)->find($id);

        if (!$ressource) {
            throw $this->createNotFoundException('La ressource demandée n\'existe pas.');
        }
        $this->denyAccessUnlessGranted('OWNER', $ressource);

        if (!$this->isCsrfTokenValid('delete'.$ressource->getId(), $request->getPayload()->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        // Stocker le typeRessource avant suppression pour la redirection aprés
        $typeRessource = $ressource->getTypeRessource();

        $entityManager->remove($ressource);
        $entityManager->flush();

        // Redirect selon typeRessource
        if ($typeRessource === 'Animale') {
            return $this->redirectToRoute('list_ressources_animales');
        } else {
            return $this->redirectToRoute('list_ressources_vegetales');
        }
    }
}
