<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Component\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Component\HttpClient\RetryableHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class OpenWeatherService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(OPENWEATHER_API_KEY)%')]
        private readonly string $apiKey,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function getForecast(string $city): array
    {
        if (trim($this->apiKey) === '' || str_contains($this->apiKey, 'CHANGE_ME')) {
            $this->logger->error('OpenWeather API configuration is missing or invalid.');
            throw ExternalServiceException::unavailable('Weather service');
        }

        try {
            $client = new RetryableHttpClient($this->httpClient, null, 2);
            $response = $client->request('GET', 'https://api.openweathermap.org/data/2.5/forecast', [
                'query' => [
                    'q' => $city,
                    'appid' => $this->apiKey,
                    'units' => 'metric',
                ],
                'timeout' => 5,
                'max_duration' => 15,
            ]);

            return $response->toArray();
        } catch (HttpExceptionInterface|TransportExceptionInterface|\JsonException $exception) {
            $this->logger->error('OpenWeather API request failed.', [
                'exception_class' => $exception::class,
            ]);

            throw ExternalServiceException::unavailable('Weather service');
        }
    }
}
