<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Productions;
use App\Entity\User;
use App\Form\ProductionsType;
use App\Repository\ProductionsRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

use Symfony\Bundle\SecurityBundle\Security;
#[IsGranted('ROLE_USER')]
final class ProductionsController extends AbstractController
{
    #[Route('/productions/animales', name: 'list_productions_animales')]
    public function listProductionsAnimales(EntityManagerInterface $entityManager, Security $security): Response
    {
        $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $productions = $entityManager->getRepository(Productions::class)->findByTypeRessource('Animale', $user);
    
        return $this->render('BackOffice/Ressources_Production/Productions/indexA.html.twig', [
            'productions' => $productions,
        ]);
    }
    
    #[Route('/productions/vegetales', name: 'list_productions_vegetales')]
    public function listProductionsVegetales(EntityManagerInterface $entityManager,Security $security): Response
    {
         $user = $security->getUser();
        if (!$user instanceof User) {
            throw $this->createAccessDeniedException();
        }
        $productions = $entityManager->getRepository(Productions::class)->findByTypeRessource('Végétale',$user);
    
        return $this->render('BackOffice/Ressources_Production/Productions/indexV.html.twig', [
            'productions' => $productions,
        ]);
    }
    
    #[Route('/productions/new', name: 'app_productions_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager, Security $security): Response
    {
        if (!$security->getUser() instanceof User) {
            throw $this->createAccessDeniedException('You must be logged in to create production.');
        }

        $production = new Productions();
        $form = $this->createForm(ProductionsType::class, $production);
        $form->handleRequest($request);
    
        if ($form->isSubmitted() && $form->isValid()) {
            $this->denyAccessUnlessGranted('OWNER', $production->getRessource());
            $entityManager->persist($production);
            $entityManager->flush();
            $this->addFlash('success', 'Opération ajoutée avec succès!');
    
            // Get the type of ressource
            $type = $production->getRessource()->getTypeRessource();
            $route = $type === 'Animale' ? 'list_productions_animales' : 'list_productions_vegetales';
    
            return $this->redirectToRoute($route, [], Response::HTTP_SEE_OTHER);
        }
    
        return $this->render('BackOffice/Ressources_Production/Productions/new.html.twig', [
            'production' => $production,
            'form' => $form,
        ]);
    }
    

    #[Route('/productions/{id}', name: 'app_productions_show', methods: ['GET'])]
    public function show(Productions $production): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $production);
        return $this->render('BackOffice/Ressources_Production/Productions/show.html.twig', [
            'production' => $production,
        ]);
    }

    #[Route('/productions/{id}/edit', name: 'app_productions_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Productions $production, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $production);
        $form = $this->createForm(ProductionsType::class, $production);
        $form->handleRequest($request);
    
        if ($form->isSubmitted() && $form->isValid()) {
            $this->denyAccessUnlessGranted('OWNER', $production->getRessource());
            $entityManager->flush();
    
            // Get the type of ressource
            $type = $production->getRessource()->getTypeRessource();
            $route = $type === 'Animale' ? 'list_productions_animales' : 'list_productions_vegetales';
    
            return $this->redirectToRoute($route, [], Response::HTTP_SEE_OTHER);
        }
    
        return $this->render('BackOffice/Ressources_Production/Productions/edit.html.twig', [
            'production' => $production,
            'form' => $form,
        ]);
    }
    

    #[Route('/productions/{id}', name: 'app_productions_delete', methods: ['POST'])]
    public function delete(Request $request, Productions $production, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $production);
        if ($this->isCsrfTokenValid('delete'.$production->getId(), $request->getPayload()->getString('_token'))) {
            // Get the type of ressource before deletion
            $type = $production->getRessource()->getTypeRessource();
    
            $entityManager->remove($production);
            $entityManager->flush();
    
            // Redirect based on ressource type
            $route = $type === 'Animale' ? 'list_productions_animales' : 'list_productions_vegetales';
    
            return $this->redirectToRoute($route, [], Response::HTTP_SEE_OTHER);
        }
    
        return $this->redirectToRoute('app_productions_index', [], Response::HTTP_SEE_OTHER);
    }
    
}
