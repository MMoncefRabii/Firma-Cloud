<?php

namespace App\Tests\Service;

use App\Service\ExternalServiceException;
use App\Service\StripeCheckoutService;
use App\Service\TimeoutSmtpTransportFactory;
use App\Service\WeatherService;
use App\DependencyInjection\EnvVarProcessor\MailerDsnProcessor;
use App\Entity\Reservations;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Mailer\Transport\Dsn;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\TransportFactoryInterface;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class ExternalServiceHandlingTest extends TestCase
{
    public function testWeatherRequestRetriesTemporaryServerErrors(): void
    {
        $client = new MockHttpClient([
            new MockResponse('temporary failure', ['http_code' => 503]),
            new MockResponse('{"current":{"temp_c":20,"condition":{"text":"Sunny"}}}', ['http_code' => 200]),
        ]);
        $service = new WeatherService($client, 'valid-weather-key', new NullLogger());

        self::assertSame(
            ['current' => ['temp_c' => 20, 'condition' => ['text' => 'Sunny']]],
            $service->getWeather('Tunis'),
        );
    }

    public function testMissingWeatherApiKeyIsReportedAsUnavailable(): void
    {
        $client = new MockHttpClient();
        $service = new WeatherService($client, 'CHANGE_ME', new NullLogger());

        try {
            $service->getWeather('Tunis');
            self::fail('Expected missing API configuration to fail.');
        } catch (ExternalServiceException $exception) {
            self::assertSame('Weather service is temporarily unavailable.', $exception->getMessage());
        }
    }

    public function testMailerProcessorAddsAndValidatesSmtpTimeout(): void
    {
        $processor = new MailerDsnProcessor();
        $dsn = $processor->getEnv('mailer_dsn', 'MAILER_DSN', static fn (): string => 'smtp://user:pass@example.com');

        self::assertSame('smtp://user:pass@example.com?timeout=10', $dsn);
        self::assertSame(
            'smtp://user:pass@example.com?timeout=8',
            $processor->getEnv('mailer_dsn', 'MAILER_DSN', static fn (): string => 'smtp://user:pass@example.com?timeout=8'),
        );

        $this->expectException(\InvalidArgumentException::class);
        $processor->getEnv('mailer_dsn', 'MAILER_DSN', static fn (): string => 'smtp://user:pass@example.com?timeout=0');
    }

    public function testSmtpFactoryAppliesConfiguredSocketTimeout(): void
    {
        $transport = new EsmtpTransport('example.com', 587, false);
        $smtpFactory = $this->createMock(TransportFactoryInterface::class);
        $smtpFactory->expects(self::once())
            ->method('create')
            ->willReturn($transport);

        $gmailFactory = $this->createMock(TransportFactoryInterface::class);
        $factory = new TimeoutSmtpTransportFactory($smtpFactory, $gmailFactory);

        self::assertSame($transport, $factory->create(new Dsn('smtp', 'example.com', options: ['timeout' => 7])));
        self::assertSame(7.0, $transport->getStream()->getTimeout());
    }

    public function testStripePlaceholderKeyFailsWithoutExposingConfiguration(): void
    {
        $service = new StripeCheckoutService('sk_test_CHANGE_ME', 'eur', new NullLogger());

        try {
            $service->createCheckoutSession(new Reservations(), 'https://example.test/success', 'https://example.test/cancel');
            self::fail('Expected placeholder Stripe configuration to fail.');
        } catch (ExternalServiceException $exception) {
            self::assertSame('Payment processing is temporarily unavailable.', $exception->getMessage());
            self::assertStringNotContainsString('CHANGE_ME', $exception->getMessage());
        }
    }
}
