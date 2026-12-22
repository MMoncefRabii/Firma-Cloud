<?php
namespace App\Controller;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Service\WeatherService;
use App\Service\OpenWeatherService;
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

        return $this->json($this->openWeatherService->getForecast('Tunis'));
    }

    #[Route('/weather', name: 'weather_show')]
    public function showWeather(Request $request): Response
    {
        // Get the selected city from the request
        $city = $request->query->get('city', 'Tunis');
        $weatherData = $this->weatherService->getWeather($city);
    
        // Log the API response for debugging
        error_log(print_r($weatherData, true));
    
        // Check if the API response contains the expected data
        if (!isset($weatherData['weather']) || !is_array($weatherData['weather']) || empty($weatherData['weather'])) {
            $weatherCondition = 'Unknown'; // Default to unknown if data is missing
        } else {
            $weatherCondition = $weatherData['weather'][0]['main']; // Example: "Rain"
        }
    
        // Log the weather condition for debugging
        error_log("Weather Condition: " . $weatherCondition);
    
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
    
        // Get corresponding image, or default if not found
        $weatherImage = $weatherImages[$weatherCondition] ?? 'Clear.jpg';
    
        // Log the selected image for debugging
        error_log("Selected Image: " . $weatherImage);
    
        return $this->render('BackOffice/Ressources_Production/meteo.html.twig', [
            'city' => $city,
            'weather' => $weatherData,
            'weatherImage' => $weatherImage,
        ]);
    }
    
}
