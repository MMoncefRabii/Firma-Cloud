<?php
namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Repository\RevenusRepository;
use App\Repository\DepensesRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Dompdf\Dompdf;
use Dompdf\Options;

#[IsGranted('ROLE_ADMIN')]
final class ApiRentabiliteController extends AbstractController
{
    #[Route('/api/rentabilite', name: 'app_api_rentabilite')]
    public function index(): Response
    {
        return $this->render('api_rentabilite/index.html.twig', [
            'controller_name' => 'ApiRentabiliteController',
        ]);
    }

    #[Route('/api/rentabilite/total', name: 'app_api_rentabilite_agri')]
    public function generateRentabilitePdf(
        RevenusRepository $revenusRepo,
        DepensesRepository $depensesRepo
    ): Response {
        // Récupérer les revenus et les dépenses
        $revenus = $revenusRepo->findAll();
        $depenses = $depensesRepo->findAll();
    
        // Initialiser un tableau pour stocker les rentabilités par mois
        $rentabilites = [];
        $meilleurMois = null;
        $rentabiliteMax = 0;
    
        // Calculer les rentabilités par mois
        foreach ($revenus as $revenu) {
            $mois = $revenu->getDateRevenu()->format('M Y');
            if (!isset($rentabilites[$mois])) {
                $rentabilites[$mois] = ['revenus' => 0, 'depenses' => 0];
            }
            $rentabilites[$mois]['revenus'] += $revenu->getMontantRevenu();
        }
    
        // Calculer les dépenses par mois
        foreach ($depenses as $depense) {
            $mois = $depense->getDateDepense()->format('M Y');
            if (!isset($rentabilites[$mois])) {
                $rentabilites[$mois] = ['revenus' => 0, 'depenses' => 0];
            }
            $rentabilites[$mois]['depenses'] += $depense->getMontantDepense();
        }
    
        // Calculer la rentabilité pour chaque mois et déterminer le meilleur mois
        foreach ($rentabilites as $mois => $data) {
            $rentabilites[$mois]['rentabilite'] = $data['revenus'] - $data['depenses'];
            if ($rentabilites[$mois]['rentabilite'] > $rentabiliteMax) {
                $rentabiliteMax = $rentabilites[$mois]['rentabilite'];
                $meilleurMois = $mois;
            }
        }
    
        // Encoder le logo en Base64
        $logoPath = $this->getParameter('kernel.project_dir') . '/public/assets/images/logo-dark.png';
    
        if (!file_exists($logoPath)) {
            throw new \Exception("Le fichier du logo est introuvable à l'emplacement : " . $logoPath);
        }
    
        $logoData = base64_encode(file_get_contents($logoPath));
        $logoSrc = 'data:image/png;base64,' . $logoData;
    
        // Générer le contenu du PDF avec Twig
        $html = $this->renderView('rentabilite.html.twig', [
            'rentabilites' => $rentabilites,
            'logoSrc' => $logoSrc,
            'mois' => $meilleurMois,  // Ajouter la variable mois pour afficher dans le PDF
            'meilleurMois' => $meilleurMois,
            'rentabiliteMax' => $rentabiliteMax,
        ]);
    
        // Générer le PDF avec Dompdf
        $pdfOptions = new Options();
        $pdfOptions->set('defaultFont', 'Arial');
        $dompdf = new Dompdf($pdfOptions);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
    
        // Retourner la réponse PDF
        return new Response($dompdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="rentabilite.pdf"',
        ]);
    }
}
