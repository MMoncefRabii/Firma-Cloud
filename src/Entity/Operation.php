<?php

namespace App\Entity;

use App\Repository\OperationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: OperationRepository::class)]
class Operation
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank(message: "Le moyen de paiement est obligatoire.")]
#[Assert\Choice(
    choices: ["chèque", "espèce"],
    message: "Le moyen de paiement doit être soit 'chèque' soit 'espèce'."
)]
    private ?string $moyen = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank(message: "Le statut de paiement est obligatoire.")]
#[Assert\Choice(
    choices: ["annulée", "validée", "en attente"],
    message: "Le statut de paiement doit être 'annulée', 'validée' ou 'en attente'."
)]
    private ?string $statut = null;
    #[Assert\NotBlank(message: "La description est obligatoire.")]
    #[Assert\Length(
        min: 5,
        minMessage: "La description doit contenir au moins {{ limit }} caractères."
    )]
    #[ORM\Column(length: 30)]
    private ?string $description = null;

    #[ORM\OneToOne(inversedBy: 'operation', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: true)]
    private ?Revenus $idRevenu = null;

    #[ORM\OneToOne(inversedBy: 'operation', cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: true)]
    private ?Depenses $idDepense = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    private ?\DateTimeInterface $dateOperation = null;
    public function __construct()
    {
        // Initialisation de la date d'opération à partir de la dépense ou du revenu
        if ($this->idDepense instanceof Depenses) {
            $this->dateOperation = $this->idDepense->getDate();
        } elseif ($this->idRevenu instanceof Revenus) {
            $this->dateOperation = $this->idRevenu->getDate();
        }
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getMoyen(): ?string
    {
        return $this->moyen;
    }

    public function setMoyen(string $moyen): static
    {
        $this->moyen = $moyen;

        return $this;
    }

    public function getStatut(): ?string
    {
        return $this->statut;
    }

    public function setStatut(string $statut): static
    {
        $this->statut = $statut;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getIdRevenu(): ?Revenus
    {
        return $this->idRevenu;
    }

    public function setIdRevenu(Revenus $idRevenu): self
    {
        $this->idRevenu = $idRevenu;

        return $this;
    }

    public function getIdDepense(): ?Depenses
    {
        return $this->idDepense;
    }

    public function setIdDepense(Depenses $idDepense): self
    {
        $this->idDepense = $idDepense;

        return $this;
    }

    public function getDateOperation(): ?\DateTimeInterface
    {
        return $this->dateOperation;
    }

    public function setDateOperation(\DateTimeInterface $dateOperation): static
    {
        $this->dateOperation = $dateOperation;

        return $this;
    }
}
