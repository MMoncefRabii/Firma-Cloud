<?php

namespace App\Service;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class OAuthHttpClientFactory
{
    public static function create(): Client
    {
        $handler = HandlerStack::create();
        $handler->push(Middleware::retry(
            static function (int $retries, RequestInterface $request, ?ResponseInterface $response = null, ?\Throwable $exception = null): bool {
                if ($retries >= 2 || strtoupper($request->getMethod()) !== 'GET') {
                    return false;
                }

                if ($exception instanceof ConnectException) {
                    return true;
                }

                $statusCode = $response?->getStatusCode();

                return $statusCode === 429 || ($statusCode !== null && $statusCode >= 500);
            },
            static fn (int $retries): int => 100 * (2 ** max(0, $retries - 1)),
        ), 'oauth_idempotent_get_retry');

        return new Client([
            'handler' => $handler,
            'timeout' => 10,
            'connect_timeout' => 5,
        ]);
    }
}
