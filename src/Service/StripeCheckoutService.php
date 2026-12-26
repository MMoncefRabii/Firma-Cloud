<?php

namespace App\Service;

use App\Entity\Reservations;
use Psr\Log\LoggerInterface;
use Stripe\ApiRequestor;
use Stripe\Exception\ApiErrorException;
use Stripe\HttpClient\ClientInterface;
use Stripe\HttpClient\CurlClient;
use Stripe\StripeClient;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final class StripeCheckoutService
{
    public function __construct(
        #[Autowire('%env(STRIPE_SECRETKEY)%')]
        private readonly string $secretKey,
        #[Autowire('%env(STRIPE_CURRENCY)%')]
        private readonly string $currency,
        private readonly LoggerInterface $logger,
        private readonly ?ClientInterface $httpClient = null,
    ) {
    }

    public function createCheckoutSession(Reservations $reservation, string $successUrl, string $cancelUrl): string
    {
        $reservationId = $reservation->getId();

        try {
            $this->validateConfiguration();

            $previousHttpClient = ApiRequestor::httpClient();
            try {
                $httpClient = $this->httpClient ?? new CurlClient();
                if ($this->httpClient === null) {
                    $httpClient->setConnectTimeout(5);
                    $httpClient->setTimeout(10);
                }
                ApiRequestor::setHttpClient($httpClient);

                $stripe = new StripeClient([
                    'api_key' => $this->secretKey,
                    'max_network_retries' => 2,
                ]);

                $checkout = $stripe->checkout->sessions->create([
                    'line_items' => [[
                        'price_data' => [
                            'currency' => strtolower($this->currency),
                            'product_data' => [
                                'name' => 'Réservation #' . $reservationId,
                            ],
                            'unit_amount' => (int) round($reservation->getPrixTotal() * 100),
                        ],
                        'quantity' => 1,
                    ]],
                    'mode' => 'payment',
                    'success_url' => $successUrl,
                    'cancel_url' => $cancelUrl,
                ], [
                    'idempotency_key' => sprintf('reservation-%s-%s', $reservationId, bin2hex(random_bytes(16))),
                ]);

                if (!is_string($checkout->url) || $checkout->url === '') {
                    throw new \UnexpectedValueException('Stripe returned an invalid checkout URL.');
                }

                return $checkout->url;
            } finally {
                ApiRequestor::setHttpClient($previousHttpClient);
            }
        } catch (\Throwable $exception) {
            $this->logger->error('Stripe checkout session creation failed.', [
                'reservation_id' => $reservationId,
                'exception_class' => $exception::class,
                'stripe_error' => $exception instanceof ApiErrorException ? $exception->getStripeCode() : null,
            ]);

            throw ExternalServiceException::unavailable('Payment processing');
        }
    }

    private function validateConfiguration(): void
    {
        if (
            !preg_match('/^sk_(test|live)_[A-Za-z0-9]+$/', $this->secretKey)
            || str_contains($this->secretKey, 'CHANGE_ME')
        ) {
            throw new \InvalidArgumentException('Stripe secret key is missing or invalid.');
        }

        if (!preg_match('/^[a-zA-Z]{3}$/', $this->currency)) {
            throw new \InvalidArgumentException('Stripe currency must be a three-letter ISO code.');
        }
    }
}
