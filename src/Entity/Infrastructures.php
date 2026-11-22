<?php

namespace App\Entity;

use App\Repository\InfrastructuresRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: InfrastructuresRepository::class)]
class Infrastructures
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[Assert\NotBlank(message: "Le nom est obligatoire.")]
    #[Assert\Regex(
        pattern: "/^[^;:,\[\]{}~#=°@^|?]+$/",
        message: "Le nom ne doit pas contenir les caractères suivants : ; : , ] [ } { ~ # = ° @ ^ | ?"
    )]
    #[ORM\Column(length: 25)]
    private ?string $nomInfrastructure = null;

    #[Assert\NotBlank(message: "Le Type est obligatoire.")]
    #[ORM\Column(length: 25)]
    private ?string $typeInfrastructure = null;

    #[Assert\NotBlank(message: "La description est obligatoire.")]
    #[Assert\Length(
        min: 25,
        minMessage: "La description doit contenir au moins {{ limit }} caractères.",
    )]
    #[ORM\Column(length: 255)]
    private ?string $descriptionInfrastructure = null;

    #[Assert\NotBlank(message: "L'état est obligatoire.")]
    #[ORM\Column(length: 50)]
    private ?string $etatInfrastructure = null;

    #[ORM\ManyToOne(inversedBy: 'IdInfrastructure')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $idUser = null;

    #[ORM\OneToMany(mappedBy: 'infrastructure', targetEntity: Maintenances::class, cascade: ['persist', 'remove'])]
    private Collection $maintenances;

    public function __construct()
    {
        $this->maintenances = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomInfrastructure(): ?string
    {
        return $this->nomInfrastructure;
    }

    public function setNomInfrastructure(string $nomInfrastructure): static
    {
        $this->nomInfrastructure = $nomInfrastructure;
        return $this;
    }

    public function getTypeInfrastructure(): ?string
    {
        return $this->typeInfrastructure;
    }

    public function setTypeInfrastructure(string $typeInfrastructure): static
    {
        $this->typeInfrastructure = $typeInfrastructure;
        return $this;
    }

    public function getDescriptionInfrastructure(): ?string
    {
        return $this->descriptionInfrastructure;
    }

    public function setDescriptionInfrastructure(string $descriptionInfrastructure): static
    {
        $this->descriptionInfrastructure = $descriptionInfrastructure;
        return $this;
    }

    public function getEtatInfrastructure(): ?string
    {
        return $this->etatInfrastructure;
    }

    public function setEtatInfrastructure(string $etatInfrastructure): static
    {
        $this->etatInfrastructure = $etatInfrastructure;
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

    public function getMaintenances(): Collection
    {
        return $this->maintenances;
    }

    public function addMaintenance(Maintenances $maintenance): static
    {
        if (!$this->maintenances->contains($maintenance)) {
            $this->maintenances->add($maintenance);
            $maintenance->setInfrastructure($this);
        }
        return $this;
    }

    public function removeMaintenance(Maintenances $maintenance): static
    {
        if ($this->maintenances->removeElement($maintenance)) {
            if ($maintenance->getInfrastructure() === $this) {
                $maintenance->setInfrastructure(null);
            }
        }
        return $this;
    }

}
