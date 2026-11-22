<?php
namespace App\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

class WeatherService
{
    private $httpClient;
    private $apiKey;

    public function __construct(HttpClientInterface $httpClient)
    {
        $this->httpClient = $httpClient;
        $this->apiKey = '[REDACTED]'; // Remplace par ta clé API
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
