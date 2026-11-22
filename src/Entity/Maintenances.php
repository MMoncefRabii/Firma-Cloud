<?php

namespace App\Entity;

use App\Repository\MaintenancesRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: MaintenancesRepository::class)]
class Maintenances
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank(message: "Le nom est obligatoire.")]
    #[ORM\Column(length: 50)]
    private ?string $nomMaintenance = null;

    #[Assert\NotBlank(message: "Le type est obligatoire.")]
    #[ORM\Column(length: 50)]
    private ?string $typeMaintenance = null;

    #[Assert\Type("\DateTimeInterface", message: "Format de date invalide.")]
    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $dateMaintenance = null;

    #[Assert\NotBlank(message: "La description est obligatoire.")]
    #[ORM\Column(length: 255)]
    private ?string $descriptionMaintenance = null;

    #[Assert\NotBlank(message: "L'état est obligatoire.")]
    #[ORM\Column(length: 50)]
    private ?string $etatMaintenance = null;

    #[Assert\NotBlank(message: "Le coût est obligatoire.")]
    #[ORM\Column]
    private ?float $coutMaintenance = null;

    #[ORM\ManyToOne(inversedBy: 'maintenances')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Infrastructures $infrastructure = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomMaintenance(): ?string
    {
        return $this->nomMaintenance;
    }

    public function setNomMaintenance(string $nomMaintenance): static
    {
        $this->nomMaintenance = $nomMaintenance;
        return $this;
    }

    public function getTypeMaintenance(): ?string
    {
        return $this->typeMaintenance;
    }

    public function setTypeMaintenance(string $typeMaintenance): static
    {
        $this->typeMaintenance = $typeMaintenance;
        return $this;
    }

    public function getDateMaintenance(): ?\DateTimeInterface
    {
        return $this->dateMaintenance;
    }

    public function setDateMaintenance(?\DateTimeInterface $dateMaintenance): void
    {
        $this->dateMaintenance = $dateMaintenance ?: new \DateTime();
    }

    public function getDescriptionMaintenance(): ?string
    {
        return $this->descriptionMaintenance;
    }

    public function setDescriptionMaintenance(string $descriptionMaintenance): static
    {
        $this->descriptionMaintenance = $descriptionMaintenance;
        return $this;
    }

    public function getEtatMaintenance(): ?string
    {
        return $this->etatMaintenance;
    }

    public function setEtatMaintenance(string $etatMaintenance): static
    {
        $this->etatMaintenance = $etatMaintenance;
        return $this;
    }

    public function getCoutMaintenance(): ?float
    {
        return $this->coutMaintenance;
    }

    public function setCoutMaintenance(float $coutMaintenance): static
    {
        $this->coutMaintenance = $coutMaintenance;
        return $this;
    }

    public function getInfrastructure(): ?Infrastructures
    {
        return $this->infrastructure;
    }

    public function setInfrastructure(?Infrastructures $infrastructure): static
    {
        $this->infrastructure = $infrastructure;
        return $this;
    }

}
