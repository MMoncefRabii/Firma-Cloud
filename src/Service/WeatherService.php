<?php
namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Component\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Component\HttpClient\RetryableHttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WeatherService
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        #[Autowire('%env(WEATHER_API_KEY)%')]
        private readonly string $apiKey,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function getWeather(string $city): array
    {
        return $this->request('current.json', ['q' => $city, 'aqi' => 'no']);
    }

    public function getHistoricalWeather(string $city, string $date): array
    {
        return $this->request('history.json', ['q' => $city, 'dt' => $date, 'aqi' => 'no']);
    }

    private function request(string $endpoint, array $query): array
    {
        if (trim($this->apiKey) === '' || str_contains($this->apiKey, 'CHANGE_ME')) {
            $this->logger->error('Weather API configuration is missing or invalid.');
            throw ExternalServiceException::unavailable('Weather service');
        }

        try {
            $client = new RetryableHttpClient($this->httpClient, null, 2);
            $response = $client->request('GET', 'https://api.weatherapi.com/v1/' . $endpoint, [
                'query' => ['key' => $this->apiKey] + $query,
                'timeout' => 5,
                'max_duration' => 15,
            ]);

            $weatherData = $response->toArray();
            if (
                $endpoint === 'current.json'
                && (!isset($weatherData['current']['condition']['text']) || !is_string($weatherData['current']['condition']['text']))
            ) {
                throw new \UnexpectedValueException('Weather API response did not contain current conditions.');
            }
            if (
                $endpoint === 'history.json'
                && (
                    !is_numeric($weatherData['forecast']['forecastday'][0]['day']['maxtemp_c'] ?? null)
                    || !is_numeric($weatherData['forecast']['forecastday'][0]['day']['mintemp_c'] ?? null)
                )
            ) {
                throw new \UnexpectedValueException('Weather API response did not contain historical temperatures.');
            }

            return $weatherData;
        } catch (HttpExceptionInterface|TransportExceptionInterface|\JsonException|\UnexpectedValueException $exception) {
            $this->logger->error('Weather API request failed.', [
                'endpoint' => $endpoint,
                'exception_class' => $exception::class,
            ]);

            throw ExternalServiceException::unavailable('Weather service');
        }
    }
}
