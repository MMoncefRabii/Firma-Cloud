<?php
namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use App\Form\PlantImageType;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Component\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

#[IsGranted('ROLE_USER')]
class PlantController extends AbstractController
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(PLANT_API_KEY)%')]
        private readonly string $plantApiKey,
    ) {
    }

    #[Route("/plant/disease-detection", name:"plant_disease_detection")]
     
    public function diseaseDetection(Request $request, LoggerInterface $logger): Response
    {
        $form = $this->createForm(PlantImageType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $imageFile = $form->get('image')->getData();

            if ($imageFile) {
                // Call the Plant.id API
                $apiResponse = $this->callPlantIdApi($imageFile, $logger);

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

    private function callPlantIdApi($imageFile, LoggerInterface $logger): array
    {
        if (trim($this->plantApiKey) === '' || str_contains($this->plantApiKey, 'CHANGE_ME')) {
            $logger->error('Plant identification API configuration is missing or invalid.');

            return ['error' => 'Plant identification is temporarily unavailable. Please try again later.'];
        }

        $contents = file_get_contents($imageFile->getPathname());
        if ($contents === false) {
            $logger->error('Plant identification image could not be read.');

            return ['error' => 'The uploaded image could not be processed.'];
        }
        $imageContent = base64_encode($contents);

        try {
            $response = $this->httpClient->request('POST', 'https://api.plant.id/v2/identify', [
                'headers' => [
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'api_key' => $this->plantApiKey,
                    'images' => [$imageContent],
                    'plant_details' => ['common_names', 'url', 'wiki_description', 'disease'],
                    "suggestions_count"=> 10,
                ],
                'timeout' => 10,
                'max_duration' => 20,
            ]);

            return $response->toArray();
        } catch (HttpExceptionInterface|TransportExceptionInterface|\JsonException $exception) {
            $logger->error('Plant detection service request failed.', [
                'exception_class' => $exception::class,
            ]);
            return [
                'error' => 'Plant identification is temporarily unavailable. Please try again later.',
            ];
        }
    }
}