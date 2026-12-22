<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Security\Http\Attribute\IsGranted;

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

    public function testUserAndAdminRoutesRequireTheirDeclaredRoles(): void
    {
        $adminController = new \ReflectionClass(\App\Controller\DashboardPageAdminController::class);
        $adminAttributes = $adminController->getAttributes(IsGranted::class);
        self::assertCount(1, $adminAttributes);
        self::assertSame('ROLE_ADMIN', $adminAttributes[0]->newInstance()->attribute);

        $checkAuth = new \ReflectionMethod(
            \App\Controller\CommandesController::class,
            'checkAuth'
        );
        $checkAuthAttributes = $checkAuth->getAttributes(IsGranted::class);
        self::assertCount(1, $checkAuthAttributes);
        self::assertSame('ROLE_USER', $checkAuthAttributes[0]->newInstance()->attribute);
    }

    public function testAdministrativeAndUserActionsKeepTheirRoleRestrictions(): void
    {
        $adminActions = [
            [\App\Controller\UserController::class, 'userList'],
            [\App\Controller\UserController::class, 'bannUser'],
            [\App\Controller\DashboardPageController::class, 'commande'],
        ];

        foreach ($adminActions as [$controller, $method]) {
            $attributes = (new \ReflectionMethod($controller, $method))->getAttributes(IsGranted::class);
            self::assertCount(1, $attributes, sprintf('%s::%s must declare a role.', $controller, $method));
            self::assertSame('ROLE_ADMIN', $attributes[0]->newInstance()->attribute);
        }

        $productAdd = new \ReflectionMethod(\App\Controller\ProduitsController::class, 'add');
        $attributes = $productAdd->getAttributes(IsGranted::class);
        self::assertCount(1, $attributes);
        self::assertSame('ROLE_USER', $attributes[0]->newInstance()->attribute);

        $reservationController = new \ReflectionClass(\App\Controller\ReservationsController::class);
        $attributes = $reservationController->getAttributes(IsGranted::class);
        self::assertCount(1, $attributes);
        self::assertSame('ROLE_USER', $attributes[0]->newInstance()->attribute);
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
