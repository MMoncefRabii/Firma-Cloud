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
        RevenusRepository $revenuRepo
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

        if (!file_exists($logoPath)) {
            throw new \Exception("Le fichier du logo est introuvable à l'emplacement : " . $logoPath);
        }
        
        $logoData = base64_encode(file_get_contents($logoPath));
        $logoSrc = 'data:image/png;base64,' . $logoData;
        
    
        // Générer le contenu du PDF avec Twig
        $html = $this->renderView('pdf.html.twig', [
            'productions' => $productions,
            'logoSrc' => $logoSrc
        ]);
    
        // Générer le PDF avec Dompdf
        $pdfOptions = new Options();
        $pdfOptions->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($pdfOptions);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
    
        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="finance.pdf"',
        ]);
    }
}
