<?php

namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Repository\ProductionsRepository;
use App\Repository\RevenusRepository;
use App\Repository\DepensesRepository;

use Dompdf\Dompdf;
use Dompdf\Options;
use Psr\Log\LoggerInterface;




#[IsGranted('ROLE_ADMIN')]
final class FinanceController extends AbstractController
{
    #[Route('/finance', name: 'app_finance')]
    public function index(): Response
    {
        return $this->render('finance/index.html.twig', [
            'controller_name' => 'FinanceController',
        ]);
    }
    #[Route('/finance/pdf', name: 'app_finance_pdf')]
    public function generatePdf(
        ProductionsRepository $productionRepo, 
        DepensesRepository $depenseRepo, 
        RevenusRepository $revenuRepo,
        LoggerInterface $logger,
    ): Response 
    {
        // Récupérer toutes les productions
        $productions = $productionRepo->findAll();
    
        // Ajouter les dépenses et revenus associés à chaque production
        foreach ($productions as $production) {
            $production->depenses = $depenseRepo->findBy(['idProduction' => $production->getId()]);
            $production->revenus = $revenuRepo->findBy(['idProduction' => $production->getId()]);
        }
    
        // Encoder le logo en Base64
        $logoPath = $this->getParameter('kernel.project_dir') . '/public/assets/images/logo-dark.png';

        $logoContents = @file_get_contents($logoPath);
        if ($logoContents === false) {
            $logger->error('Finance PDF logo could not be read.');

            return new Response('Unable to generate the PDF right now.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        $logoData = base64_encode($logoContents);
        $logoSrc = 'data:image/png;base64,' . $logoData;
        
    
        // Générer le contenu du PDF avec Twig
        $html = $this->renderView('pdf.html.twig', [
            'productions' => $productions,
            'logoSrc' => $logoSrc
        ]);
    
        // Générer le PDF avec Dompdf
        try {
            $pdfOptions = new Options();
            $pdfOptions->set('defaultFont', 'Arial');
            $pdfOptions->setIsRemoteEnabled(false);
            $dompdf = new Dompdf($pdfOptions);
            $dompdf->loadHtml($html);
            $dompdf->setPaper('A4', 'portrait');
            $dompdf->render();
            $pdfOutput = $dompdf->output();
        } catch (\Throwable $exception) {
            $logger->error('Finance PDF generation failed.', ['exception_class' => $exception::class]);

            return new Response('Unable to generate the PDF right now.', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return new Response($pdfOutput, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="finance.pdf"',
        ]);
    }
}
