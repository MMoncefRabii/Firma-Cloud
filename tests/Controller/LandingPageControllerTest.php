<?php

namespace App\Tests\Controller;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class LandingPageControllerTest extends WebTestCase
{
    public function testIndex(): void
    {
        $client = static::createClient();
        $client->request('GET', '/homepage');

        self::assertResponseRedirects('/user/login');

        $client->followRedirect();
        self::assertResponseIsSuccessful();
    }
}
