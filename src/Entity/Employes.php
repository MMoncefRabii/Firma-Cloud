<?php

namespace App\Entity;

use App\Repository\EmployesRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

//ajoute
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EmployesRepository::class)]
class Employes
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 2048)]
    #[Assert\NotBlank(message: "Le nom est obligatoire!")]
    #[Assert\Length(
        min: 3,
        minMessage: "Le nom doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $nomEmploye = null;

    #[ORM\Column(length: 2048)]
    #[Assert\NotBlank(message: "Le prénom est obligatoire!")]
    #[Assert\Length(
        min: 3,
        minMessage: "Le prénom doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $prenomEmploye = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "Sexe est obligatoire!")]
    #[Assert\Choice(choices: ["Homme", "Femme"], message: "Le sexe doit être 'Homme' ou 'Femme'")]
    private ?string $sexeEmploye = null;

    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\LessThanOrEqual("today", message: "La date de naissance ne peut pas être dans le futur!")]
    #[Assert\LessThanOrEqual("-18 years", message: "L'employé doit avoir au moins 18 ans!")]    
    private ?\DateTimeInterface $dateNaissanceEmploye = null;

    #[ORM\Column(type: Types::DATE_MUTABLE)]
    #[Assert\LessThanOrEqual("today", message: "La date d'embauche ne peut pas être dans le futur!")]
    #[Assert\GreaterThan(propertyPath: "dateNaissanceEmploye", message: "La date d'embauche doit être supérieure à la date de naissance!")]

    private ?\DateTimeInterface $dateEmbauche = null;

    #[ORM\Column]
    #[Assert\NotBlank(message: "Le salaire est obligatoire!")]
    #[Assert\Positive(message: "Le salaire doit être un nombre positif!")]
    private ?float $salaire = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank(message: "La fonction est obligatoire!")]
    #[Assert\Length(
        min: 3,
        minMessage: "La fonction doit contenir au moins {{ limit }} caractères."
    )]
    private ?string $fonction = null;

    #[ORM\ManyToOne(inversedBy: 'idEmploye')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $idUser = null;

    /**
     * @var Collection<int, Task>
     */

    #[ORM\OneToMany(targetEntity: Task::class, mappedBy: 'employe', orphanRemoval: true)]
    private Collection $tasks;

    public function __construct()
    {
        $this->tasks = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomEmploye(): ?string
    {
        return $this->nomEmploye;
    }

    public function setNomEmploye(string $nomEmploye): static
    {
        $this->nomEmploye = $nomEmploye;

        return $this;
    }

    public function getPrenomEmploye(): ?string
    {
        return $this->prenomEmploye;
    }

    public function setPrenomEmploye(string $prenomEmploye): static
    {
        $this->prenomEmploye = $prenomEmploye;

        return $this;
    }

    public function getSexeEmploye(): ?string
    {
        return $this->sexeEmploye;
    }

    public function setSexeEmploye(string $sexeEmploye): static
    {
        $this->sexeEmploye = $sexeEmploye;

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

    public function getDateNaissanceEmploye(): ?\DateTimeInterface
    {
        return $this->dateNaissanceEmploye;
    }

    public function setDateNaissanceEmploye(\DateTimeInterface $dateNaissanceEmploye): static
    {
        $this->dateNaissanceEmploye = $dateNaissanceEmploye;

        return $this;
    }

    public function getDateEmbauche(): ?\DateTimeInterface
    {
        return $this->dateEmbauche;
    }

    public function setDateEmbauche(\DateTimeInterface $dateEmbauche): static
    {
        $this->dateEmbauche = $dateEmbauche;

        return $this;
    }

    public function getSalaire(): ?float
    {
        return $this->salaire;
    }

    public function setSalaire(float $salaire): static
    {
        $this->salaire = $salaire;

        return $this;
    }

    public function getFonction(): ?string
    {
        return $this->fonction;
    }

    public function setFonction(string $fonction): static
    {
        $this->fonction = $fonction;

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


    /**
     * @return Collection<int, Task>
     */
    public function getTasks(): Collection
    {
        return $this->tasks;
    }

    public function addTask(Task $task): static
    {
        if (!$this->tasks->contains($task)) {
            $this->tasks->add($task);
            $task->setEmploye($this);
        }

        return $this;
    }

    public function removeTask(Task $task): static
    {
        if ($this->tasks->removeElement($task)) {
            // set the owning side to null (unless already changed)
            if ($task->getEmploye() === $this) {
                $task->setEmploye(null);
            }
        }

        return $this;
    }

    // Fonction pour valider la date d'embauche
    public function validateEmbaucheDate(ExecutionContextInterface $context)
    {
        if ($this->dateNaissanceEmploye && $this->dateEmbauche) {
            $dateNaissancePlus18 = (clone $this->dateNaissanceEmploye)->modify('+18 years');
            if ($this->dateEmbauche < $dateNaissancePlus18) {
                $context->buildViolation('La date d\'embauche doit être supérieure à la date de naissance + 18 ans.')
                        ->addViolation();
            }
        }
    }
}
