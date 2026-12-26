<?php

namespace App\Tests\Integration;

use App\Service\ExternalServiceException;
use App\Service\OpenWeatherService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class OpenWeatherServiceIntegrationTest extends TestCase
{
    public function testForecastUsesConfiguredQueryAndReturnsDecodedResponse(): void
    {
        $request = null;
        $httpClient = new MockHttpClient(static function (string $method, string $url, array $options) use (&$request): MockResponse {
            $request = [$method, $url, $options];

            return new MockResponse('{"city":{"name":"Paris"},"list":[]}');
        });
        $service = new OpenWeatherService(
            $httpClient,
            'integration-test-key',
            $this->createMock(LoggerInterface::class),
        );

        $forecast = $service->getForecast('Paris');

        self::assertSame(['city' => ['name' => 'Paris'], 'list' => []], $forecast);
        self::assertNotNull($request);
        self::assertSame('GET', $request[0]);
        self::assertSame('/data/2.5/forecast', parse_url($request[1], PHP_URL_PATH));
        parse_str((string) parse_url($request[1], PHP_URL_QUERY), $query);
        self::assertSame([
            'q' => 'Paris',
            'appid' => 'integration-test-key',
            'units' => 'metric',
        ], $query);
    }

    public function testUpstreamClientErrorIsLoggedAndConvertedToUnavailable(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('error')
            ->with('OpenWeather API request failed.', self::arrayHasKey('exception_class'));
        $service = new OpenWeatherService(
            new MockHttpClient(new MockResponse('{"message":"invalid city"}', ['http_code' => 400])),
            'integration-test-key',
            $logger,
        );

        $this->expectException(ExternalServiceException::class);
        $this->expectExceptionMessage('Weather service is temporarily unavailable.');

        $service->getForecast('Unknown');
    }

    public function testMissingApiKeyIsLoggedAndRejectedBeforeRequest(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('error')
            ->with('OpenWeather API configuration is missing or invalid.');
        $httpClient = new MockHttpClient(static function (): never {
            self::fail('A request must not be sent without an API key.');
        });
        $service = new OpenWeatherService($httpClient, 'CHANGE_ME', $logger);

        $this->expectException(ExternalServiceException::class);

        $service->getForecast('Paris');
    }
}
