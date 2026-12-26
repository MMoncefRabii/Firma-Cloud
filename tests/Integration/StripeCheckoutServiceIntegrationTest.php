<?php

namespace App\Tests\Integration;

use App\Entity\Reservations;
use App\Service\StripeCheckoutService;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Stripe\ApiRequestor;
use Stripe\HttpClient\ClientInterface;

final class StripeCheckoutServiceIntegrationTest extends TestCase
{
    public function testCheckoutSessionUsesReservationDetailsAndRestoresStripeHttpClient(): void
    {
        $previousHttpClient = ApiRequestor::httpClient();
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->expects(self::once())
            ->method('request')
            ->with(
                'post',
                self::stringContains('/v1/checkout/sessions'),
                self::anything(),
                self::callback(static function (array $params): bool {
                    return $params['mode'] === 'payment'
                        && $params['line_items'][0]['price_data']['currency'] === 'eur'
                        && $params['line_items'][0]['price_data']['product_data']['name'] === 'Réservation #42'
                        && $params['line_items'][0]['price_data']['unit_amount'] === 1235
                        && $params['success_url'] === 'https://example.test/success'
                        && $params['cancel_url'] === 'https://example.test/cancel';
                }),
                false,
            )
            ->willReturn([
                '{"id":"cs_test_simulated","object":"checkout.session","url":"https://checkout.stripe.com/test-session"}',
                200,
                ['content-type' => 'application/json'],
            ]);
        $reservation = (new Reservations())->setPrixTotal(12.345);
        $id = new \ReflectionProperty(Reservations::class, 'id');
        $id->setValue($reservation, 42);
        $service = new StripeCheckoutService(
            'sk_test_integration',
            'EUR',
            $this->createMock(LoggerInterface::class),
            $httpClient,
        );

        try {
            self::assertSame(
                'https://checkout.stripe.com/test-session',
                $service->createCheckoutSession(
                    $reservation,
                    'https://example.test/success',
                    'https://example.test/cancel',
                ),
            );
            self::assertSame($previousHttpClient, ApiRequestor::httpClient());
        } finally {
            ApiRequestor::setHttpClient($previousHttpClient);
        }
    }

    public function testInvalidStripeConfigurationFailsWithoutCallingStripe(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('error')
            ->with('Stripe checkout session creation failed.', self::arrayHasKey('exception_class'));
        $httpClient = $this->createMock(ClientInterface::class);
        $httpClient->expects(self::never())->method('request');
        $service = new StripeCheckoutService(
            'CHANGE_ME',
            'EUR',
            $logger,
            $httpClient,
        );

        $this->expectException(\App\Service\ExternalServiceException::class);

        $service->createCheckoutSession(new Reservations(), '/success', '/cancel');
    }
}
