<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Depenses;
use App\Entity\User;
use App\Form\DepensesType;
use App\Repository\DepensesRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/depenses')]
#[IsGranted('ROLE_ADMIN')]
final class DepensesController extends AbstractController
{
   #[Route(name: 'app_depenses_index', methods: ['GET'])]
public function index(DepensesRepository $depensesRepository): Response
{
    $user = $this->getUser(); // récupère l'utilisateur connecté
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }
    $depenses = $depensesRepository->findByUser($user); // récupère ses dépenses

    return $this->render('depenses/index.html.twig', [
        'depenses' => $depenses,
    ]);
}

   #[Route('/new', name: 'app_depenses_new', methods: ['GET', 'POST'])]
public function new(Request $request, EntityManagerInterface $entityManager): Response
{
    $user = $this->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }

    // Create a new instance of Depenses entity
    $depense = new Depenses();

    // Create the form and pass the current user as an option
    $form = $this->createForm(DepensesType::class, $depense, [
        'user' => $user,
        'include_all' => $this->isGranted('ROLE_ADMIN'),
    ]);

    // Handle the form submission
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $this->denyAccessUnlessGranted('OWNER', $depense->getIdProduction());
        // Persist the Depenses entity in the database
        $entityManager->persist($depense);
        $entityManager->flush();

        // Flash message for success
        $this->addFlash('success', 'Dépense ajoutée avec succès!');

        // Redirect to the same page to avoid resubmission on refresh
        return $this->redirectToRoute('app_depenses_new', [], Response::HTTP_SEE_OTHER);
    } else {
        // Collect validation errors if the form is not valid
        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $fieldName = $error->getOrigin()?->getName() ?: 'Global';
            $errors[$fieldName][] = $error->getMessage();
        }
    }

    // Render the form view with error messages if any
    return $this->render('depenses/new.html.twig', [
        'depense' => $depense,
        'form' => $form->createView(),
        'errors' => $errors,
    ]);
}

    #[Route('/{id}', name: 'app_depenses_show', methods: ['GET'])]
    public function show(Depenses $depense): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $depense);
        return $this->render('depenses/show.html.twig', [
            'depense' => $depense,
            
        ]);
    }

    #[Route('/{id}/edit', name: 'app_depenses_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Depenses $depense, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $depense);
        $user = $this->getUser();
        $form = $this->createForm(DepensesType::class, $depense, [
            'user' => $user,
            'include_all' => $this->isGranted('ROLE_ADMIN'),
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->denyAccessUnlessGranted('OWNER', $depense->getIdProduction());
            $entityManager->flush();

            return $this->redirectToRoute('app_depenses_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('depenses/edit.html.twig', [
            'depense' => $depense,
            'form' => $form,
        ]);
    }

    #[Route('/{id}/delete', name: 'app_depenses_delete', methods: ['POST'])]
    public function delete(Request $request, Depenses $depense, EntityManagerInterface $entityManager): Response
    {
        $this->denyAccessUnlessGranted('OWNER', $depense);
        if ($this->isCsrfTokenValid('delete'.$depense->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($depense);
            $entityManager->flush();
        }

        return $this->redirectToRoute('app_depenses_index', [], Response::HTTP_SEE_OTHER);
    }
}
