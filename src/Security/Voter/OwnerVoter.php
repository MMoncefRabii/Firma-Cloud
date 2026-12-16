<?php

namespace App\Security\Voter;

use App\Entity\Commande;
use App\Entity\CommandeProduit;
use App\Entity\Depenses;
use App\Entity\Employes;
use App\Entity\Equipements;
use App\Entity\Infrastructures;
use App\Entity\Maintenances;
use App\Entity\Notification;
use App\Entity\Operation;
use App\Entity\Produit;
use App\Entity\Productions;
use App\Entity\Project;
use App\Entity\Reservations;
use App\Entity\ResetPasswordRequest;
use App\Entity\Ressources;
use App\Entity\Revenus;
use App\Entity\Task;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

final class OwnerVoter extends Voter
{
    public const OWNER = 'OWNER';
    public const EQUIPMENT_OWNER = 'EQUIPMENT_OWNER';
    public const RESERVATION_PARTICIPANT = 'RESERVATION_PARTICIPANT';

    protected function supports(string $attribute, mixed $subject): bool
    {
        if ($attribute === self::OWNER) {
            return $subject instanceof User
                || $subject instanceof Project
                || $subject instanceof Task
                || $subject instanceof Ressources
                || $subject instanceof Productions
                || $subject instanceof Depenses
                || $subject instanceof Revenus
                || $subject instanceof Employes
                || $subject instanceof Equipements
                || $subject instanceof Infrastructures
                || $subject instanceof Maintenances
                || $subject instanceof Produit
                || $subject instanceof Reservations
                || $subject instanceof Commande
                || $subject instanceof CommandeProduit
                || $subject instanceof Operation
                || $subject instanceof Notification
                || $subject instanceof ResetPasswordRequest;
        }

        return $subject instanceof Reservations
            && in_array($attribute, [self::EQUIPMENT_OWNER, self::RESERVATION_PARTICIPANT], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            return true;
        }

        if ($subject instanceof Reservations) {
            $isReservationOwner = $subject->getUser() === $user;
            $isEquipmentOwner = $subject->getEquipement()?->getIdUserP() === $user;

            return match ($attribute) {
                self::OWNER => $isReservationOwner,
                self::EQUIPMENT_OWNER => $isEquipmentOwner,
                self::RESERVATION_PARTICIPANT => $isReservationOwner || $isEquipmentOwner,
                default => false,
            };
        }

        if ($subject instanceof Operation) {
            return $this->isOperationOwner($subject, $user);
        }

        return $this->ownerOf($subject) === $user;
    }

    private function ownerOf(object $subject): ?User
    {
        return match (true) {
            $subject instanceof User => $subject,
            $subject instanceof Project => $subject->getUser(),
            $subject instanceof Task => $subject->getProject()?->getUser(),
            $subject instanceof Ressources => $subject->getIdUser(),
            $subject instanceof Productions => $subject->getRessource()?->getIdUser(),
            $subject instanceof Depenses, $subject instanceof Revenus =>
                $subject->getIdProduction()?->getRessource()?->getIdUser(),
            $subject instanceof Employes => $subject->getIdUser(),
            $subject instanceof Equipements => $subject->getIdUserP(),
            $subject instanceof Infrastructures => $subject->getIdUser(),
            $subject instanceof Maintenances => $subject->getInfrastructure()?->getIdUser(),
            $subject instanceof Produit => $subject->getIdVendeur(),
            $subject instanceof Reservations => $subject->getUser(),
            $subject instanceof Commande => $subject->getIdAcheteur(),
            $subject instanceof CommandeProduit => $subject->getIdCommande()?->getIdAcheteur(),
            $subject instanceof Notification => $subject->getUser(),
            $subject instanceof ResetPasswordRequest => $subject->getUser(),
            default => null,
        };
    }

    private function isOperationOwner(Operation $operation, User $user): bool
    {
        $revenueOwner = $operation->getIdRevenu()?->getIdProduction()?->getRessource()?->getIdUser();
        $expenseOwner = $operation->getIdDepense()?->getIdProduction()?->getRessource()?->getIdUser();

        return $revenueOwner === $user || $expenseOwner === $user;
    }
}
