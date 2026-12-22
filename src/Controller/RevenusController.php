<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Revenus;
use App\Entity\User;
use App\Form\RevenuType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\HttpFoundation\Request;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Security\Csrf\CsrfTokenManagerInterface;
use Symfony\Component\Security\Csrf\CsrfToken;



#[IsGranted('ROLE_ADMIN')]
final class RevenusController extends AbstractController
{
    #[Route('/revenus', name: 'app_revenus')]
    public function index(): Response
    {
        return $this->render('BackOffice/Plan_Affaires/listRevenus.html.twig', [
            'controller_name' => 'RevenusController',
          
        ]);
    }
   #[Route('/revenus/add', name: 'revenus_add')]
public function addRevenu(Request $request, EntityManagerInterface $entityManager): Response
{
    $user = $this->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }

    $revenu = new Revenus();
    $form = $this->createForm(RevenuType::class, $revenu, [
        'user' => $user,
        'include_all' => $this->isGranted('ROLE_ADMIN'),
    ]);

    $form->handleRequest($request);
    if ($form->isSubmitted() && $form->isValid()) {
        $this->denyAccessUnlessGranted('OWNER', $revenu->getIdProduction());
        $entityManager->persist($revenu);
        $entityManager->flush();
        $this->addFlash('success', 'Revenu ajouté avec succès!');

        return $this->redirectToRoute('revenus_add'); // Redirect to the add page or another relevant page
    } else {
        // Collect validation errors and store them in a flash message
        $errors = [];
        foreach ($form->getErrors(true) as $error) {
            $fieldName = $error->getOrigin()?->getName() ?: 'Global';
            $errors[$fieldName][] = $error->getMessage();
        }
    }

    return $this->render('BackOffice/Plan_Affaires/addRevenus.html.twig', [
        'form' => $form->createView(),
        'errors' => $errors,
    ]);
}

   #[Route('/revenus/list', name: 'list_revenus')]
public function listRevenus(EntityManagerInterface $entityManager): Response
{
    $user = $this->getUser();
    if (!$user instanceof User) {
        throw $this->createAccessDeniedException();
    }

    $revenus = $entityManager->getRepository(Revenus::class)->findByUser($user);

    return $this->render('BackOffice/Plan_Affaires/listRevenus.html.twig', [
        'revenus' => $revenus,
    ]);
}
    #[Route('/revenu/{id}/edit', name: 'revenu_edit')]
public function editRevenus(Request $request, Revenus $revenu, EntityManagerInterface $entityManager): Response
{
    $this->denyAccessUnlessGranted('OWNER', $revenu);
    $form = $this->createForm(RevenuType::class, $revenu, [
        'user' => $this->getUser(),
        'include_all' => $this->isGranted('ROLE_ADMIN'),
    ]);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $this->denyAccessUnlessGranted('OWNER', $revenu->getIdProduction());
        $entityManager->flush();
        return $this->redirectToRoute('list_revenus');
    }

    return $this->render('BackOffice/Plan_Affaires/editRevenu.html.twig', [
        'form' => $form->createView(),
    ]);
}
#[Route('/revenu/{id}/delete', name: 'revenu_delete', methods: ['DELETE'])]
public function deleteRevenu(Request $request, $id, EntityManagerInterface $entityManager): Response
{
    $revenu = $entityManager->getRepository(Revenus::class)->find($id);

    if (!$revenu) {
        throw $this->createNotFoundException('Le revenu demandé n\'existe pas.');
    }
    $this->denyAccessUnlessGranted('OWNER', $revenu);

    if (!$this->isCsrfTokenValid('delete'.$revenu->getId(), $request->getPayload()->getString('_token'))) {
        throw $this->createAccessDeniedException('Invalid CSRF token.');
    }

    $entityManager->remove($revenu);
    $entityManager->flush();

    return $this->redirectToRoute('list_revenus'); // Ou la route que tu veux après la suppression
}


}
