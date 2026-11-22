<?php

namespace App\Security\OauthRegistrationService;

use App\Repository\UserRepository;
use League\OAuth2\Client\Provider\GoogleUser;
use App\Entity\User;

class OauthRegistrationService
{
    public function __construct(private UserRepository $repository) {}

    public function registerUser($resourceOwner, $userRepository)
    {
        // Crear una nueva instancia de User
        $user = (new User())
            ->setEmail($resourceOwner->getEmail()) // Email del usuario
            ->setUsername($resourceOwner->getFirstName()) // Nombre de usuario
            ->setSurnameUser($resourceOwner->getLastName()) // Apellido del usuario
            ->setRoles(['ROLE_USER'])
            ->setGoogleId($resourceOwner->getId()) // Establecer el ID de Google
            ->setIsBanned(false) // Inicialmente el usuario no está baneado
            ->setIsOnline(true) // Inicialmente, el usuario está en línea
            ->setIsArchived(false); // Inicialmente, el usuario no está archivado
        // Persistir el nuevo usuario en la base de datos
        $userRepository->addOauth($user, true); // Supone que tu repositorio tiene un método `save`

        return $user; // Retornar el usuario registrado o cualquier dato adicional que necesites
    }
    // Removed save method to avoid using the undefined $_em property.
}
