<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class AccessControlTest extends WebTestCase
{
    public function testAnonymousVisitorsAreRedirectedToLogin(): void
    {
        $client = static::createClient();
        $client->request('GET', '/dashboardAdmin');

        self::assertResponseRedirects('/user/login');

        $client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    public function testCreateAdminRouteIsNotFound(): void
    {
        $client = static::createClient();
        $client->request('GET', '/create-admin');

        self::assertResponseStatusCodeSame(404);
    }

    public function testLoginAndErrorPagesArePublic(): void
    {
        $client = static::createClient();

        $client->request('GET', '/user/login');
        self::assertResponseIsSuccessful();

        $client->request('GET', '/access-denied');
        self::assertResponseRedirects('/error');

        $client->followRedirect();
        self::assertResponseIsSuccessful();

        $client->request('GET', '/error');
        self::assertResponseIsSuccessful();
    }

    public function testAnonymousCheckoutReturnsStructuredUnauthorizedJson(): void
    {
        $client = static::createClient();

        $client->request(
            'POST',
            '/commander',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            json_encode(['adresseCommande' => '123 Main Street'], JSON_THROW_ON_ERROR)
        );

        self::assertResponseStatusCodeSame(401);
        self::assertResponseHeaderSame('content-type', 'application/json');
        self::assertJsonStringEqualsJsonString(
            '{"success":false,"message":"Connectez-vous pour passer une commande."}',
            $client->getResponse()->getContent()
        );
    }
}
