<?php

namespace App\Entity;

use App\Repository\EquipementsRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: EquipementsRepository::class)]
class Equipements
{   
  
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;


#[Assert\NotBlank(message: "Le nom est obligatoire.")]
#[Assert\Regex(
    pattern: "/^[^0-9]*$/",
    message: "Le nom ne doit pas contenir de chiffres."
)]
    #[ORM\Column(length: 50)]
    private ?string $name = null;


    #[Assert\NotBlank(message: "La description est obligatoire.")]
    #[ORM\Column(length: 255)]
    private ?string $descriptionE = null;



    #[Assert\NotBlank(message: "Le prix est obligatoire.")]
    #[Assert\Type(type: 'float', message: "Le prix doit être un nombre à virgule flottante ou décimal.")]
    #[ORM\Column]
    private ?float $pricePerDay = null;

    #[ORM\Column(length: 100)]
    private ?string $etat = null;


#[Assert\NotBlank(message: "La localisation est obligatoire.")]
    #[ORM\Column(length: 255)]
    private ?string $localisation = null;


   
    #[ORM\Column(length: 255)]
    private ?string $imagePath = null;


    #[ORM\ManyToOne(inversedBy: 'equipements')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $idUserP = null;

    /**
     * @var Collection<int, Reservations>
     */
    #[ORM\OneToMany(targetEntity: Reservations::class, mappedBy: 'equipement', orphanRemoval: true)]
    private Collection $reservations;

    public function __construct()
    {
        $this->reservations = new ArrayCollection();
    }


    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescriptionE(): ?string
    {
        return $this->descriptionE;
    }

    public function setDescriptionE(string $descriptionE): static
    {
        $this->descriptionE = $descriptionE;

        return $this;
    }

    public function getPricePerDay(): ?float
    {
        return $this->pricePerDay;
    }

    public function setPricePerDay(float $pricePerDay): static
    {
        $this->pricePerDay = $pricePerDay;

        return $this;
    }

    public function isAvailable(): bool
    {
        $today = new \DateTimeImmutable('today');

        foreach ($this->reservations as $reservation) {
            if ($reservation->getStatus() !== ReservationStatus::CONFIRMED) {
                continue;
            }

            $dateDebut = $reservation->getDateDebut();
            $dateFin = $reservation->getDateFin();
            if ($dateDebut === null || $dateFin === null) {
                continue;
            }

            $start = \DateTimeImmutable::createFromInterface($dateDebut);
            $end = \DateTimeImmutable::createFromInterface($dateFin);

            if ($start <= $today && $end > $today) {
                return false;
            }
        }

        return true;
    }

    public function getEtat(): ?string
    {
        return $this->etat;
    }

    public function setEtat(string $etat): static
    {
        $this->etat = $etat;

        return $this;
    }

    public function getLocalisation(): ?string
    {
        return $this->localisation;
    }

    public function setLocalisation(string $localisation): static
    {
        $this->localisation = $localisation;

        return $this;
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function setImagePath(string $imagePath): static
    {
        $this->imagePath = $imagePath;

        return $this;
    }



    public function getIdUserP(): ?User
    {
        return $this->idUserP;
    }

    public function setIdUserP(?User $idUserP): static
    {
        $this->idUserP = $idUserP;

        return $this;
    }

    /**
     * @return Collection<int, Reservations>
     */
    public function getReservations(): Collection
    {
        return $this->reservations;
    }

    public function addReservation(Reservations $reservation): static
    {
        if (!$this->reservations->contains($reservation)) {
            $this->reservations->add($reservation);
            $reservation->setEquipement($this);
        }

        return $this;
    }

    public function removeReservation(Reservations $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getEquipement() === $this) {
                $reservation->setEquipement(null);
            }
        }

        return $this;
    }
}
