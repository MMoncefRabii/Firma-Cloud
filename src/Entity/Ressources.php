<?php

namespace App\Entity;

use App\Repository\RessourcesRepository;
use Doctrine\ORM\Mapping as ORM;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

//ajoute
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: RessourcesRepository::class)]
#[ORM\HasLifecycleCallbacks]
class Ressources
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
    private ?string $nomRessource = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "Type est obligatoire!")]
    #[Assert\Choice(choices: ["Animale", "Végétale"], message: "Le type doit être 'Animale' ou 'Végétale'")]
    private ?string $typeRessource = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "Région est obligatoire!")]
    #[Assert\Choice(choices: ["Nord", "Sud", "Centre"], message: "La région doit être 'Nord' ou 'Sud' ou 'Centre'")]
    private ?string $regionRessource = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "l'état est obligatoire!")]
    #[Assert\Length(
        min: 4,
        minMessage: "L'état doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $etatRessource = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: "l'âge est obligatoire!")]
    #[Assert\Positive(message: "L'âge doit être un nombre positif!")]
    private ?int $ageRessource = null;

    #[ORM\ManyToOne(inversedBy: 'idRessource')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $idUser = null;

    #[ORM\OneToMany(mappedBy: 'ressource', targetEntity: Productions::class, cascade: ['persist', 'remove'])]
    private Collection $productions;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "La catégorie est obligatoire!")]
    #[Assert\Length(
        min: 3,
        minMessage: "L'état doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $categorieRessource = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $inventoryManaged = false;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: "La quantité doit être un nombre positif ou nul.")]
    private ?float $quantity = null;

    #[ORM\Column(length: 20, nullable: true)]
    private ?string $unit = null;

    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero(message: "Le coût doit être un nombre positif ou nul.")]
    private ?float $cost = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $acquisitionDate = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "Le statut est obligatoire.")]
    private string $status = 'Disponible';

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct()
    {
        $this->productions = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomRessource(): ?string
    {
        return $this->nomRessource;
    }

    public function setNomRessource(string $nomRessource): static
    {
        $this->nomRessource = $nomRessource;

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(?string $image): self
    {
        $this->image = $image;
        return $this;
    }

    public function getTypeRessource(): ?string
    {
        return $this->typeRessource;
    }

    public function setTypeRessource(string $typeRessource): static
    {
        $this->typeRessource = $typeRessource;

        return $this;
    }

    public function getRegionRessource(): ?string
    {
        return $this->regionRessource;
    }

    public function setRegionRessource(string $regionRessource): static
    {
        $this->regionRessource = $regionRessource;

        return $this;
    }

    public function getEtatRessource(): ?string
    {
        return $this->etatRessource;
    }

    public function setEtatRessource(string $etatRessource): static
    {
        $this->etatRessource = $etatRessource;

        return $this;
    }

    public function getAgeRessource(): ?int
    {
        return $this->ageRessource;
    }

    public function setAgeRessource(int $ageRessource): static
    {
        $this->ageRessource = $ageRessource;

        return $this;
    }

    public function getIdUser(): ?User
    {
        return $this->idUser;
    }

    public function setIdUser(?User $idUser): static
    {
        $this->idUser = $idUser;

        return $this;
    }

    public function getProductions(): Collection
    {
        return $this->productions;
    }
    
    public function addProduction(Productions $production): static
    {
        if (!$this->productions->contains($production)) {
            $this->productions[] = $production;
            $production->setRessource($this); // Maintain bidirectional relation
        }
    
        return $this;
    }
    
    public function removeProduction(Productions $production): static
    {
        if ($this->productions->removeElement($production)) {
            // Set the owning side to null (unless already changed)
            if ($production->getRessource() === $this) {
                $production->setRessource(null);
            }
        }
    
        return $this;
    }

    public function getCategorieRessource(): ?string
    {
        return $this->categorieRessource;
    }

    public function setCategorieRessource(string $categorieRessource): static
    {
        $this->categorieRessource = $categorieRessource;

        return $this;
    }

    public function isInventoryManaged(): bool
    {
        return $this->inventoryManaged;
    }

    public function setInventoryManaged(bool $inventoryManaged): static
    {
        $this->inventoryManaged = $inventoryManaged;

        if (!$inventoryManaged) {
            $this->quantity = null;
            $this->unit = null;
            $this->cost = null;
            $this->acquisitionDate = null;
        }

        return $this;
    }

    public function getQuantity(): ?float
    {
        return $this->quantity;
    }

    public function setQuantity(?float $quantity): static
    {
        $this->quantity = $quantity;

        return $this;
    }

    public function getUnit(): ?string
    {
        return $this->unit;
    }

    public function setUnit(?string $unit): static
    {
        $this->unit = $unit;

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

    public function getAcquisitionDate(): ?\DateTimeImmutable
    {
        return $this->acquisitionDate;
    }

    public function setAcquisitionDate(?\DateTimeImmutable $acquisitionDate): static
    {
        $this->acquisitionDate = $acquisitionDate;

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
}
