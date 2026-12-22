<?php

namespace App\Tests\Security\Voter;

use App\Entity\Depenses;
use App\Entity\Commande;
use App\Entity\CommandeProduit;
use App\Entity\Equipements;
use App\Entity\Productions;
use App\Entity\Produit;
use App\Entity\Project;
use App\Entity\Reservations;
use App\Entity\Ressources;
use App\Entity\Revenus;
use App\Entity\Task;
use App\Entity\User;
use App\Security\Voter\OwnerVoter;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

final class OwnerVoterTest extends TestCase
{
    public function testProjectAndTaskAccessFollowsProjectOwner(): void
    {
        $owner = $this->user();
        $otherUser = $this->user();
        $project = (new Project())->setUser($owner);
        $task = (new Task())->setProject($project);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($owner, $project));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($otherUser, $project));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($owner, $task));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($otherUser, $task));
    }

    public function testProductionAndFinancialRecordsFollowResourceOwner(): void
    {
        $owner = $this->user();
        $otherUser = $this->user();
        $resource = (new Ressources())->setIdUser($owner);
        $production = (new Productions())->setRessource($resource);
        $expense = (new Depenses())->setIdProduction($production);
        $revenue = (new Revenus())->setIdProduction($production);

        foreach ([$resource, $production, $expense, $revenue] as $entity) {
            self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($owner, $entity));
            self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($otherUser, $entity));
        }
    }

    public function testReservationAccessDistinguishesRenterAndEquipmentOwner(): void
    {
        $renter = $this->user();
        $equipmentOwner = $this->user();
        $equipment = (new Equipements())->setIdUserP($equipmentOwner);
        $reservation = (new Reservations())->setUser($renter)->setEquipement($equipment);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($renter, $reservation));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($equipmentOwner, $reservation));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($equipmentOwner, $reservation, OwnerVoter::EQUIPMENT_OWNER));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($renter, $reservation, OwnerVoter::EQUIPMENT_OWNER));
    }

    public function testAdministratorsRetainAccessAcrossOwners(): void
    {
        $admin = $this->user(['ROLE_ADMIN']);
        $resource = (new Ressources())->setIdUser($this->user());

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($admin, $resource));
    }

    public function testProductAndOrderCrudFollowsSellerAndBuyerOwnership(): void
    {
        $buyer = $this->user();
        $seller = $this->user();
        $otherUser = $this->user();
        $product = (new Produit())->setIdVendeur($seller);
        $order = (new Commande())->setIdAcheteur($buyer);
        $orderProduct = (new CommandeProduit())->setIdCommande($order);

        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($seller, $product));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($buyer, $product));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($buyer, $order));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($otherUser, $order));
        self::assertSame(VoterInterface::ACCESS_GRANTED, $this->vote($buyer, $orderProduct));
        self::assertSame(VoterInterface::ACCESS_DENIED, $this->vote($seller, $orderProduct));
    }

    private function user(array $roles = []): User
    {
        return (new User())->setRoles($roles);
    }

    private function vote(User $user, object $subject, string $attribute = OwnerVoter::OWNER): int
    {
        $token = new UsernamePasswordToken($user, 'main', $user->getRoles());

        return (new OwnerVoter())->vote($token, $subject, [$attribute]);
    }
}
