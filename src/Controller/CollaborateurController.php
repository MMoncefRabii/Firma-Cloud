<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Collaborateur;
use App\Form\CollaborateurType;
use App\Repository\CollaborateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\String\Slugger\SluggerInterface;


#[Route('/collaborateur')]
#[IsGranted('ROLE_USER')]
final class CollaborateurController extends AbstractController
{
    #[Route(name: 'app_collaborateur_index', methods: ['GET'])]
    public function index(CollaborateurRepository $collaborateurRepository): Response
    {
        return $this->render('BackOffice/Collaborateurs/index.html.twig', [
            'collaborateurs' => $collaborateurRepository->findAll(),
        ]);
    }

    #[Route('/back/type/{type}', name: 'app_collaborateur_back', methods: ['GET'])]
    public function indexByTypeBack(CollaborateurRepository $collaborateurRepository, string $type): Response
    {
        $collaborateurs = $collaborateurRepository->findBy(['typeCollaborateur' => $type]);

        return $this->render('BackOffice/Collaborateurs/indexCollaborateurs.html.twig', [
            'collaborateurs' => $collaborateurs,
            'type' => $type
        ]);
    }

    #[Route('/front/type/{type}', name: 'app_collaborateur_front', methods: ['GET'])]
    public function indexByTypeFront(CollaborateurRepository $collaborateurRepository, string $type): Response
    {
        $collaborateurs = $collaborateurRepository->findBy(['typeCollaborateur' => $type]);

        $titres = [
            'Expert en agriculture' => 'Experts en Agriculture',
            'Agent de maintenance' => 'Agents de Maintenance',
            'Investisseur' => 'Nos Investisseurs',
        ];

        return $this->render('FrontOffice/Collaborateurs/indexCollaborateurs.html.twig', [
            'collaborateurs' => $collaborateurs,
            'type' => $type,
            'titre' => $titres[$type]
        ]);
    }

#[Route('/new', name: 'app_collaborateur_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $entityManager, SluggerInterface $slugger, LoggerInterface $logger): Response
{
    $collaborateur = new Collaborateur();
    $form = $this->createForm(CollaborateurType::class, $collaborateur);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $imageFile = $form->get('image')->getData();

        if ($imageFile) {
            $originalFilename = pathinfo($imageFile->getClientOriginalName(), PATHINFO_FILENAME);
            $safeFilename = $slugger->slug($originalFilename);
            $newFilename = $safeFilename . '-' . uniqid() . '.' . $imageFile->guessExtension();

            try {
                $imageFile->move(
                    $this->getParameter('uploads_directory'),
                    $newFilename
                );
                $collaborateur->setImage($newFilename);
            } catch (FileException $e) {
                $logger->error('Collaborator image upload failed.', ['exception' => $e]);
                $this->addFlash('error', 'Error uploading image');
                return $this->redirectToRoute('app_collaborateur_new');
            }
        }

        $entityManager->persist($collaborateur);
        $entityManager->flush();

        // Redirect to the type-specific listing
        return $this->redirectToRoute('app_collaborateur_back', [
            'type' => $collaborateur->getTypeCollaborateur()
        ], Response::HTTP_SEE_OTHER);
    }

    return $this->render('BackOffice/Collaborateurs/new.html.twig', [
        'collaborateur' => $collaborateur,
        'form' => $form,
    ]);
}
    #[Route('/{id}', name: 'app_collaborateur_show', methods: ['GET'])]
    public function show(Collaborateur $collaborateur): Response
    {
        return $this->render('BackOffice/Collaborateurs/show.html.twig', [
            'collaborateur' => $collaborateur,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_collaborateur_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Collaborateur $collaborateur, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(CollaborateurType::class, $collaborateur);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            return $this->redirectToRoute('app_collaborateur_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('BackOffice/Collaborateurs/edit.html.twig', [
            'collaborateur' => $collaborateur,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_collaborateur_delete', methods: ['POST'])]
    public function delete(Request $request, Collaborateur $collaborateur, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$collaborateur->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($collaborateur);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_collaborateur_index', [], Response::HTTP_SEE_OTHER);
    }
}
