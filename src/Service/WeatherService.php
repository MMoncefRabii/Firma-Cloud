<?php
namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WeatherService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(WEATHER_API_KEY)%')]
        private readonly string $apiKey,
    ) {
    }

    public function getWeather($city)
    {
        $response = $this->httpClient->request('GET', 'https://api.weatherapi.com/v1/current.json', [
            'query' => [
                'key' => $this->apiKey,
                'q' => $city,
                'aqi' => 'no', // Optionnel, pour ne pas récupérer les données sur la qualité de l'air
            ]
        ]);

        return $response->toArray();
    }

    public function getHistoricalWeather($city, $date)
    {
        $response = $this->httpClient->request('GET', 'https://api.weatherapi.com/v1/history.json', [
            'query' => [
                'key' => $this->apiKey,
                'q' => $city,
                'dt' => $date, 
                'aqi' => 'no',
            ]
        ]);
    
        return $response->toArray(); 
    }

}
