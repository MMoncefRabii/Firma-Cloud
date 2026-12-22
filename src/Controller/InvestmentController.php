<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Investment;
use App\Form\InvestmentType;
use App\Repository\InvestmentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/investments')]
#[IsGranted('ROLE_ADMIN')]
final class InvestmentController extends AbstractController
{
    #[Route('', name: 'app_investment_index', methods: ['GET'])]
    public function index(InvestmentRepository $investmentRepository): Response
    {
        return $this->render('BackOffice/Investments/index.html.twig', [
            'investments' => $investmentRepository->findBy([], ['investmentDate' => 'DESC']),
        ]);
    }

    #[Route('/new', name: 'app_investment_new', methods: ['GET', 'POST'])]
    public function new(Request $request, EntityManagerInterface $entityManager): Response
    {
        $investment = new Investment();
        $form = $this->createForm(InvestmentType::class, $investment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->persist($investment);
            $entityManager->flush();

            $this->addFlash('success', 'Investment created successfully.');

            return $this->redirectToRoute('app_investment_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('BackOffice/Investments/new.html.twig', [
            'investment' => $investment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_investment_show', methods: ['GET'])]
    public function show(Investment $investment): Response
    {
        return $this->render('BackOffice/Investments/show.html.twig', [
            'investment' => $investment,
        ]);
    }

    #[Route('/{id}/edit', name: 'app_investment_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, Investment $investment, EntityManagerInterface $entityManager): Response
    {
        $form = $this->createForm(InvestmentType::class, $investment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $entityManager->flush();

            $this->addFlash('success', 'Investment updated successfully.');

            return $this->redirectToRoute('app_investment_index', [], Response::HTTP_SEE_OTHER);
        }

        return $this->render('BackOffice/Investments/edit.html.twig', [
            'investment' => $investment,
            'form' => $form,
        ]);
    }

    #[Route('/{id}', name: 'app_investment_delete', methods: ['POST'])]
    public function delete(Request $request, Investment $investment, EntityManagerInterface $entityManager): Response
    {
        if ($this->isCsrfTokenValid('delete'.$investment->getId(), $request->getPayload()->getString('_token'))) {
            $entityManager->remove($investment);
            $entityManager->flush();

            $this->addFlash('success', 'Investment deleted successfully.');
        } else {
            $this->addFlash('error', 'The delete request could not be verified.');
        }

        return $this->redirectToRoute('app_investment_index', [], Response::HTTP_SEE_OTHER);
    }
}
