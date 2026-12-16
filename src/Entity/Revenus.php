<?php

namespace App\Entity;

use App\Repository\RevenusRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RevenusRepository::class)]
class Revenus
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 25)]
    #[Assert\NotBlank(message: "Type est obligatoire")]
    #[Assert\Length(
        min: 3,
        minMessage: "Le type doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $typeRevenu = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
   
    #[Assert\LessThanOrEqual(
        value: "today",
        message: "La date ne doit pas dépasser aujourd'hui."
    )]
    private ?\DateTimeInterface $dateRevenu = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Description est obligatoire")]
    #[Assert\Length(
        min: 5,
        minMessage: "La description doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $descriptionRevenu = null;

    #[ORM\Column]
    #[Assert\Type(type: "float", message: "Le montant doit être un nombre décimal.")]
    #[Assert\Positive(message: "Le montant doit être un nombre positif.")]
    private ?float $montantRevenu = null;

    #[ORM\ManyToOne(inversedBy: 'idRevenus')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Productions $idProduction = null;
    #[ORM\OneToOne(mappedBy: 'idRevenu', cascade: ['persist', 'remove'])]
    private ?Operation $operation = null;

    

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeRevenu(): ?string
    {
        return $this->typeRevenu;
    }

    public function setTypeRevenu(string $typeRevenu): static
    {
        $this->typeRevenu = $typeRevenu;

        return $this;
    }

    public function getDateRevenu(): ?\DateTimeInterface
    {
        return $this->dateRevenu;
    }

    public function setDateRevenu(\DateTimeInterface $dateRevenu): static
    {
        $this->dateRevenu = $dateRevenu;

        return $this;
    }

    public function getDescriptionRevenu(): ?string
    {
        return $this->descriptionRevenu;
    }

    public function setDescriptionRevenu(string $descriptionRevenu): static
    {
        $this->descriptionRevenu = $descriptionRevenu;

        return $this;
    }

    public function getMontantRevenu(): ?float
    {
        return $this->montantRevenu;
    }

    public function setMontantRevenu(float $montantRevenu): static
    {
        $this->montantRevenu = $montantRevenu;

        return $this;
    }

    public function getIdProduction(): ?Productions
    {
        return $this->idProduction;
    }

    public function setIdProduction(?Productions $idProduction): static
    {
        $this->idProduction = $idProduction;

        return $this;
    }

    public function getOperation(): ?Operation
    {
        return $this->operation;
    }

    public function setOperation(Operation $operation): static
    {
        // set the owning side of the relation if necessary
        if ($operation->getIdRevenu() !== $this) {
            $operation->setIdRevenu($this);
        }

        $this->operation = $operation;

        return $this;
    }

  
   
}
