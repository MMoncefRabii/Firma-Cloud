<?php

namespace App\Entity;

use App\Repository\DepensesRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: DepensesRepository::class)]
class Depenses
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
    private ?string $typeDepense = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
 
     #[Assert\LessThanOrEqual(
        value: "today",
        message: "La date ne doit pas dépasser aujourd'hui."
    )]
    private ?\DateTimeInterface $dateDepense = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank(message: "Description est obligatoire")]
    #[Assert\Length(
        min: 5,
        minMessage: "La description doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $descriptionDepense = null;

    #[ORM\Column]
    #[Assert\Type(type: "float", message: "Le montant doit être un nombre décimal.")]
    #[Assert\Positive(message: "Le montant doit être un nombre positif.")]
    private ?float $montantDepense = null;

    #[ORM\ManyToOne(inversedBy: 'idDepenses')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Productions $idProduction = null;

    #[ORM\OneToOne(mappedBy: 'idDepense', cascade: ['persist', 'remove'])]
    private ?Operation $operation = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTypeDepense(): ?string
    {
        return $this->typeDepense;
    }

    public function setTypeDepense(string $typeDepense): static
    {
        $this->typeDepense = $typeDepense;

        return $this;
    }

    public function getDateDepense(): ?\DateTimeInterface
    {
        return $this->dateDepense;
    }

    public function setDateDepense(\DateTimeInterface $dateDepense): static
    {
        $this->dateDepense = $dateDepense;

        return $this;
    }

    public function getDescriptionDepense(): ?string
    {
        return $this->descriptionDepense;
    }

    public function setDescriptionDepense(string $descriptionDepense): static
    {
        $this->descriptionDepense = $descriptionDepense;

        return $this;
    }

    public function getMontantDepense(): ?float
    {
        return $this->montantDepense;
    }

    public function setMontantDepense(float $montantDepense): static
    {
        $this->montantDepense = $montantDepense;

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
        if ($operation->getIdDepense() !== $this) {
            $operation->setIdDepense($this);
        }

        $this->operation = $operation;

        return $this;
    }
}
