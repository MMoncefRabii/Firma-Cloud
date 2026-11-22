<?php

namespace App\Service;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;

class AuthService extends AbstractController
{
    private string $certPath;

    public function __construct(KernelInterface $kernel)
    {
        // Ruta del certificado dentro del proyecto
        $this->certPath = $kernel->getProjectDir() . '/config/certs/cacert.pem';
    }

    public function fetchData()
    {
        $client = HttpClient::create([
            'verify_peer' => true,
            'cafile' => $this->certPath,
        ]);

        $response = $client->request('GET', 'https://oauth2.googleapis.com/token');

        return $response->getContent();
    }
}
