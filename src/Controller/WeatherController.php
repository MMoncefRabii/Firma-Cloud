<?php
namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\WeatherService;
use App\Service\OpenWeatherService;
use App\Service\ExternalServiceException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[IsGranted('ROLE_USER')]
class WeatherController extends AbstractController
{
    public function __construct(
        private readonly WeatherService $weatherService,
        private readonly OpenWeatherService $openWeatherService,
    ) {
    }

    #[Route('/weather/forecast', name: 'weather_forecast', methods: ['GET'])]
    public function forecast(): JsonResponse
    {
        if (!$this->getUser()) {
            throw $this->createAccessDeniedException('You must be logged in to view the forecast.');
        }

        try {
            return $this->json($this->openWeatherService->getForecast('Tunis'));
        } catch (ExternalServiceException) {
            return $this->json(['error' => 'Weather data is temporarily unavailable.'], Response::HTTP_SERVICE_UNAVAILABLE);
        }
    }

    #[Route('/weather', name: 'weather_show')]
    public function showWeather(Request $request): Response
    {
        $cityValue = $request->query->get('city', 'Tunis');
        $city = is_string($cityValue) && trim($cityValue) !== '' ? trim($cityValue) : 'Tunis';

        try {
            $weatherData = $this->weatherService->getWeather($city);
        } catch (ExternalServiceException) {
            return $this->render(
                'BackOffice/Ressources_Production/meteo.html.twig',
                ['city' => $city, 'weatherUnavailable' => true],
                new Response(status: Response::HTTP_SERVICE_UNAVAILABLE),
            );
        }

        $weatherCondition = $weatherData['current']['condition']['text'] ?? 'Unknown';
    
        // Mapping weather conditions to images
        $weatherImages = [
            // Clear skies
            'Clear' => 'Clear.jpg',
        
            // Cloudy conditions
            'Clouds' => 'Clouds.jpg',
            'Partly Cloudy' => 'Clouds.jpg', // Specific image for partly cloudy
            'Scattered Clouds' => 'Clouds.jpg', // Treat scattered clouds as partly cloudy
            'Broken Clouds' => 'Clouds.jpg', // Treat broken clouds as fully cloudy
            'Overcast' => 'Clouds.jpg', // Overcast is fully cloudy
        
            // Rainy conditions
            'Rain' => 'Rain.jpg',
            'Light Rain' => 'Rain.jpg',
            'Moderate Rain' => 'Rain.jpg',
            'Heavy Rain' => 'Rain.jpg',
            'Showers' => 'Rain.jpg',
        
            // Thunderstorm conditions
            'Thunderstorm' => 'Thunderstorm.jpg',
            'Thunderstorm with Light Rain' => 'Thunderstorm.jpg',
            'Thunderstorm with Heavy Rain' => 'Thunderstorm.jpg',
        
            // Snow conditions
            'Snow' => 'Snow.jpg',
            'Light Snow' => 'Snow.jpg',
            'Heavy Snow' => 'Snow.jpg',
            'Sleet' => 'Snow.jpg', // Sleet is a mix of snow and rain
            'Snow Showers' => 'Snow.jpg',
        
            // Fog/Mist/Dust conditions
            'Fog' => 'Fog.jpg',
            'Mist' => 'Fog.jpg', // Mist is similar to fog
            'Haze' => 'Fog.jpg', // Haze is similar to fog
            'Dust' => 'Dust.jpg',
            'Sand' => 'Dust.jpg', // Sandstorms are similar to dust
            'Smoke' => 'Fog.jpg', // Smoke is similar to fog
        
            // Windy conditions
            'Wind' => 'Wind.jpg',
            'Windy' => 'Wind.jpg',
        
            // Extreme conditions
            'Tornado' => 'Thunderstorm.jpg', // Tornado is extreme, use thunderstorm image
            'Hurricane' => 'Thunderstorm.jpg', // Hurricane is extreme, use thunderstorm image
            'Squalls' => 'Wind.jpg', // Squalls are strong winds
        
            // Default fallback
            'Unknown' => 'Clear.jpg', // Fallback for unknown conditions
        ];
    
        $weatherImagesByCondition = array_change_key_case($weatherImages, CASE_LOWER);
        $weatherImage = $weatherImagesByCondition[strtolower($weatherCondition)] ?? 'Clear.jpg';
    
        return $this->render('BackOffice/Ressources_Production/meteo.html.twig', [
            'city' => $city,
            'weather' => $weatherData,
            'weatherImage' => $weatherImage,
        ]);
    }
    
}
