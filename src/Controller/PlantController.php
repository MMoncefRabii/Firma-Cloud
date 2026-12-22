<?php
namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use App\Form\PlantImageType;

#[IsGranted('ROLE_USER')]
class PlantController extends AbstractController
{
    public function __construct(
        #[Autowire('%env(PLANT_API_KEY)%')]
        private readonly string $plantApiKey,
    ) {
    }

    #[Route("/plant/disease-detection", name:"plant_disease_detection")]
     
    public function diseaseDetection(Request $request): Response
    {
        $form = $this->createForm(PlantImageType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                // Call the Plant.id API
                $apiResponse = $this->callPlantIdApi($imageFile);

                // Process the API response
                return $this->render('BackOffice/Ressources_Production/Ressources/PlantAPI/result.html.twig', [
                    'apiResponse' => $apiResponse,
                ]);
            }
        }

        return $this->render('BackOffice/Ressources_Production/Ressources/PlantAPI/upload.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    private function callPlantIdApi($imageFile): array
    {
        $client = HttpClient::create();
        $imageContent = base64_encode(file_get_contents($imageFile->getPathname()));

        try {
            $response = $client->request('POST', 'https://api.plant.id/v2/identify', [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'api_key' => $this->plantApiKey,
                    'images' => [$imageContent],
                    'plant_details' => ['common_names', 'url', 'wiki_description', 'disease'],
                    "suggestions_count"=> 10,
                ],
            ]);

            return $response->toArray();
        } catch (\Exception $e) {
            return [
                'error' => 'Unable to connect to the plant detection service. Please try again later.',
            ];
        }
    }
}