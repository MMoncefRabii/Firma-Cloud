<?php

namespace App\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OpenWeatherService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(OPENWEATHER_API_KEY)%')]
        private readonly string $apiKey,
    ) {
    }

    public function getForecast(string $city): array
    {
        $response = $this->httpClient->request('GET', 'https://api.openweathermap.org/data/2.5/forecast', [
            'query' => [
                'q' => $city,
                'appid' => $this->apiKey,
                'units' => 'metric',
            ],
        ]);

        return $response->toArray();
    }
}
