<?php

namespace App\Entity;

use App\Repository\ProductionsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

//ajoute
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductionsRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Productions
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 25)]
    #[Assert\NotBlank(message: "Le nom est obligatoire!")]
    #[Assert\Length(
        min: 3,
        minMessage: "Le nom doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $nomProduction = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\LessThanOrEqual("today", message: "La date de production ne peut pas être dans le futur!")]
    private ?\DateTimeInterface $dateProduction = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: "La quantité est obligatoire!")]
    #[Assert\Positive(message: "La quantité doit être un nombre positif!")]
    private ?int $quantiteProduction = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "L'unité est obligatoire!")]
    private ?string $unitProduction = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: "Le coût doit être un nombre positif ou nul.")]
    private ?float $cost = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "Le statut est obligatoire.")]
    private string $status = 'Planifiée';

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(length: 25)]
    #[Assert\NotBlank(message: "La qualité est obligatoire!")]
    private ?string $qualiteProduction = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "Le type est obligatoire!")]
    #[Assert\Length(
        min: 3,
        minMessage: "Le type doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $typeProduction = null;

    #[ORM\ManyToOne(targetEntity: Ressources::class, inversedBy: 'productions')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Ressources $ressource = null;

    /**
     * @var Collection<int, Revenus>
     */
    #[ORM\OneToMany(targetEntity: Revenus::class, mappedBy: 'idProduction', orphanRemoval: true)]
    private Collection $idRevenus;

    /**
     * @var Collection<int, Depenses>
     */
    #[ORM\OneToMany(targetEntity: Depenses::class, mappedBy: 'idProduction', orphanRemoval: true)]
    private Collection $idDepenses;

   

    public function __construct()
    {
        $this->idDepenses = new ArrayCollection();
        $this->idRevenus = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomProduction(): ?string
    {
        return $this->nomProduction;
    }

    public function setNomProduction(string $nomProduction): static
    {
        $this->nomProduction = $nomProduction;

        return $this;
    }

    public function getDateProduction(): ?\DateTimeInterface
    {
        return $this->dateProduction;
    }

    public function setDateProduction(\DateTimeInterface $dateProduction): static
    {
        $this->dateProduction = $dateProduction;

        return $this;
    }

    public function getQuantiteProduction(): ?int
    {
        return $this->quantiteProduction;
    }

    public function setQuantiteProduction(int $quantiteProduction): static
    {
        $this->quantiteProduction = $quantiteProduction;

        return $this;
    }

    public function getUnitProduction(): ?string
    {
        return $this->unitProduction;
    }

    public function setUnitProduction(?string $unitProduction): static
    {
        $this->unitProduction = $unitProduction;

        return $this;
    }

    public function getCost(): ?float
    {
        return $this->cost;
    }

    public function setCost(?float $cost): static
    {
        $this->cost = $cost;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    #[ORM\PrePersist]
    public function initializeTimestamps(): void
    {
        $now = new \DateTimeImmutable();
        $this->createdAt ??= $now;
        $this->updatedAt = $now;
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getQualiteProduction(): ?string
    {
        return $this->qualiteProduction;
    }

    public function setQualiteProduction(string $qualiteProduction): static
    {
        $this->qualiteProduction = $qualiteProduction;

        return $this;
    }

    public function getTypeProduction(): ?string
    {
        return $this->typeProduction;
    }

    public function setTypeProduction(string $typeProduction): static
    {
        $this->typeProduction = $typeProduction;

        return $this;
    }

    public function getRessource(): ?Ressources
    {
        return $this->ressource;
    }

    public function setRessource(?Ressources $ressource): self
    {
        $this->ressource = $ressource;
        return $this;
    }

     /**
     * @return Collection<int, Revenus>
     */
    public function getIdRevenus(): Collection
    {
        return $this->idRevenus;
    }

    public function addIdRevenu(Revenus $idRevenu): static
    {
        if (!$this->idRevenus->contains($idRevenu)) {
            $this->idRevenus->add($idRevenu);
            $idRevenu->setIdProduction($this);
        }

        return $this;
    }

    public function removeIdRevenu(Revenus $idRevenu): static
    {
        if ($this->idRevenus->removeElement($idRevenu)) {
            // set the owning side to null (unless already changed)
            if ($idRevenu->getIdProduction() === $this) {
                $idRevenu->setIdProduction(null);
            }
        }

        return $this;
    }

  


    /**
     * @return Collection<int, Depenses>
     */
    public function getIdDepenses(): Collection
    {
        return $this->idDepenses;
    }

    public function addIdDepense(Depenses $idDepense): static
    {
        if (!$this->idDepenses->contains($idDepense)) {
            $this->idDepenses->add($idDepense);
            $idDepense->setIdProduction($this);
        }

        return $this;
    }

    public function removeIdDepense(Depenses $idDepense): static
    {
        if ($this->idDepenses->removeElement($idDepense)) {
            // set the owning side to null (unless already changed)
            if ($idDepense->getIdProduction() === $this) {
                $idDepense->setIdProduction(null);
            }
        }

        return $this;
    }

  

  

    
}
