<?php

namespace App\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\HttpClient\Exception\HttpExceptionInterface;
use Symfony\Component\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Component\HttpClient\RetryableHttpClient;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class AuthService
{
    private string $certPath;

    public function __construct(
        KernelInterface $kernel,
        private readonly HttpClientInterface $httpClient,
        private readonly LoggerInterface $logger,
    ) {
        $this->certPath = $kernel->getProjectDir() . '/config/certs/cacert.pem';
    }

    public function fetchData(): string
    {
        if (!is_file($this->certPath) || !is_readable($this->certPath)) {
            $this->logger->error('OAuth CA certificate bundle is missing or unreadable.');
            throw ExternalServiceException::unavailable('OAuth provider');
        }

        try {
            $client = new RetryableHttpClient(
                $this->httpClient->withOptions([
                    'verify_peer' => true,
                    'cafile' => $this->certPath,
                    'timeout' => 10,
                    'max_duration' => 20,
                ]),
                null,
                2,
            );
            $response = $client->request('GET', 'https://oauth2.googleapis.com/token');

            return $response->getContent();
        } catch (HttpExceptionInterface|TransportExceptionInterface $exception) {
            $this->logger->error('OAuth provider request failed.', [
                'exception_class' => $exception::class,
            ]);

            throw ExternalServiceException::unavailable('OAuth provider');
        }
    }
}
