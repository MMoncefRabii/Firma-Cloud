<?php

namespace App\Entity;

use App\Entity\Enum\AccountStatus;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: '`user`')]
#[ORM\UniqueConstraint(name: 'UNIQ_IDENTIFIER_EMAIL', fields: ['email'])]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type:"string", length:255, nullable:true)]
    private $googleId;

    #[Assert\NotBlank(message:'Ce champ ne doit pas être vide')] 
    #[Assert\Email(message:'Veuillez saisir une adresse email valide')]
    #[ORM\Column(length: 180)]
    private ?string $email;
    /**
     * @var list<string> The user roles
     */
    #[ORM\Column(type: 'json')]
    private array $roles = [];

    /**
     * @var string The hashed password
     */
    #[ORM\Column(nullable:true)]
    #[Assert\NotBlank(message:'Ce champ ne doit pas être vide')]
    #[Assert\Length(min: 8, max: 20)]
    private ?string $password = null;


    #[ORM\Column]
    private bool $is_verified = false;

    #[ORM\Column]
    private bool $is_online = false;

    #[ORM\Column(type: Types::STRING, length: 16, enumType: AccountStatus::class)]
    private AccountStatus $accountStatus = AccountStatus::ACTIVE;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $archivedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private ?\DateTimeImmutable $updatedAt = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message:'Ce champ ne doit pas être vide')] 
    #[Assert\Length(min: 2, max: 50), Assert\Regex(pattern: '/^[a-zA-Z]+$/', message: 'Le nom ne doit contenir que des lettres.')]
    private ?string $username = null;
    
    #[ORM\Column(length: 50)]
    #[Assert\NotBlank(message:'Ce champ ne doit pas être vide')]
    #[Assert\Length(min: 2, max: 50), Assert\Regex(pattern: '/^[a-zA-Z]+$/', message: 'Le prénom ne doit contenir que des lettres.')]
    private ?string $surnameUser = null;

    #[ORM\Column(type: Types::DATE_MUTABLE,nullable:true)]
    #[Assert\NotBlank(message:'Ce champ ne doit pas être vide')]
    private ?\DateTimeInterface $userDateBorn = null;

    #[ORM\Column(length: 20,nullable:true)]
    #[Assert\NotBlank(message:'Ce champ ne doit pas être vide')]
    #[Assert\Regex(pattern: '/^[0-9]+$/', message: 'Le numéro de téléphone ne doit contenir que des chiffres.')]
    private ?string $userPhone = null;

    #[ORM\Column(length: 255,nullable:true)]
    #[Assert\NotBlank(message:'Ce champ ne doit pas être vide')]
    #[Assert\Length(min: 5, max: 255), Assert\Regex(pattern: '/^[a-zA-Z0-9\s]+$/', message: 'L\'adresse ne doit contenir que des lettres et des chiffres.')]
    private ?string $userAddress = null;

    /**
     * @var Collection<int, Ressources>
     */
    #[ORM\OneToMany(targetEntity: Ressources::class, mappedBy: 'idUser', orphanRemoval: true)]
    private Collection $idRessource;

    /**
     * @var Collection<int, Employes>
     */
    #[ORM\OneToMany(targetEntity: Employes::class, mappedBy: 'idUser', orphanRemoval: true)]
    private Collection $idEmploye;

    /**
     * @var Collection<int, Infrastructures>
     */
    #[ORM\OneToMany(targetEntity: Infrastructures::class, mappedBy: 'idUser', orphanRemoval: true)]
    private Collection $IdInfrastructure;

    /**
     * @var Collection<int, Project>
     */
    #[ORM\OneToMany(targetEntity: Project::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $projects;

    /**
     * @var Collection<int, Produit>
     */
    #[ORM\OneToMany(targetEntity: Produit::class, mappedBy: 'idVendeur', orphanRemoval: true)]
    private Collection $produits;

    /**
     * @var Collection<int, Commande>
     */
    #[ORM\OneToMany(targetEntity: Commande::class, mappedBy: 'idAcheteur', orphanRemoval: true)]
    private Collection $commandes;


    /**
     * @var Collection<int, Equipements>
     */
    #[ORM\OneToMany(targetEntity: Equipements::class, mappedBy: 'idUserP', orphanRemoval: true)]
    private Collection $equipements;

    /**
     * @var Collection<int, Reservations>
     */
    #[ORM\OneToMany(targetEntity: Reservations::class, mappedBy: 'user', orphanRemoval: true)]
    private Collection $reservations;

    /**
     * @var Collection<int, Notification>
     */
    #[ORM\OneToMany(targetEntity: Notification::class, mappedBy: 'user')]
    private Collection $notifications;

    public function __construct()
    {
        $this->idRessource = new ArrayCollection();
        $this->idEmploye = new ArrayCollection();
        $this->IdInfrastructure = new ArrayCollection();
        $this->projects = new ArrayCollection();
        $this->produits = new ArrayCollection();
        $this->commandes = new ArrayCollection();
        $this->equipements = new ArrayCollection();
        $this->reservations = new ArrayCollection();
        $this->notifications = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = $this->createdAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }
    public function getIsVerified(): bool
    {
        return $this->is_verified;
    }

    public function setIsVerified(bool $is_verified): static
    {
        $this->is_verified = $is_verified;

        return $this;
    }
    public function getIsOnline(): bool
    {
        return $this->is_online;
    }

    public function setIsOnline(bool $is_online): static
    {
        $this->is_online = $is_online;

        return $this;
    }

    public function getAccountStatus(): AccountStatus
    {
        return $this->accountStatus;
    }

    public function setAccountStatus(AccountStatus $accountStatus): static
    {
        if ($accountStatus === AccountStatus::ARCHIVED
            && ($this->accountStatus !== AccountStatus::ARCHIVED || $this->archivedAt === null)
        ) {
            $this->archivedAt = new \DateTimeImmutable();
        } elseif ($accountStatus !== AccountStatus::ARCHIVED) {
            $this->archivedAt = null;
        }

        $this->accountStatus = $accountStatus;

        return $this;
    }

    public function getArchivedAt(): ?\DateTimeImmutable
    {
        return $this->archivedAt;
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
        $this->updatedAt ??= $now;
    }

    #[ORM\PreUpdate]
    public function updateTimestamp(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * @return Collection<int, Project>
     */
    public function getProjects(): Collection
    {
        return $this->projects;
    }

    public function addProject(Project $project): static
    {
        if (!$this->projects->contains($project)) {
            $this->projects->add($project);
            $project->setUser($this);
        }

        return $this;
    }

    public function removeProject(Project $project): static
    {
        // The owner column is non-null, so orphanRemoval deletes detached projects.
        $this->projects->removeElement($project);

        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }
    public function getGoogleId(): ?string
    {
        return $this->googleId;
    }
    public function setGoogleId(string $googleId): static
    {
        $this->googleId = $googleId;

        return $this;
    }

    /**
     * A visual identifier that represents this user.
     *
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     *
     * @return list<string>
     */
    public function getRoles(): array
    {
        return array_unique(
            array_merge($this->roles, ['ROLE_USER'])
        );
    }

    /**
     * @param list<string> $roles
     */
    public function setRoles(array $roles): static
    {
        $this->roles = $roles;

        return $this;
    }

    /**
     * @see PasswordAuthenticatedUserInterface
     */
    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): static
    {
        $this->password = $password;

        return $this;
    }

    /**
     * @see UserInterface
     */
    public function eraseCredentials(): void
    {
        // If you store any temporary, sensitive data on the user, clear it here
        // $this->plainPassword = null;
    }

    public function getUsername(): ?string
    {
        return $this->username;
    }

    public function setUsername(string $username): static
    {
        $this->username = $username;

        return $this;
    }
    

    public function getSurnameUser(): ?string
    {
        return $this->surnameUser;
    }

    public function setSurnameUser(string $surnameUser): static
    {
        $this->surnameUser = $surnameUser;

        return $this;
    }

    public function getUserDateBorn(): ?\DateTimeInterface
    {
        return $this->userDateBorn;
    }

    public function setUserDateBorn(\DateTimeInterface $userDateBorn): static
    {
        $this->userDateBorn = $userDateBorn;

        return $this;
    }

    public function getUserPhone(): ?string
    {
        return $this->userPhone;
    }

    public function setUserPhone(string $userPhone): static
    {
        $this->userPhone = $userPhone;

        return $this;
    }

    public function getUserAddress(): ?string
    {
        return $this->userAddress;
    }

    public function setUserAddress(string $userAddress): static
    {
        $this->userAddress = $userAddress;

        return $this;
    }

    // Métodos para añadir y quitar roles

    public function addRole(string $role): self
    {
        $roles = $this->getRoles();
        if (!in_array($role, $roles, true)) {
            $roles[] = $role;
            $this->setRoles($roles);
        }
        return $this;
    }

    public function removeRole(string $role): self
    {
        $roles = $this->getRoles();
        if (($key = array_search($role, $roles, true)) !== false) {
            unset($roles[$key]);
            $this->setRoles(array_values($roles)); // Reindexa el array
        }
        return $this;
    }

    /**
     * @return Collection<int, Ressources>
     */
    public function getIdRessource(): Collection
    {
        return $this->idRessource;
    }

    public function addIdRessource(Ressources $idRessource): static
    {
        if (!$this->idRessource->contains($idRessource)) {
            $this->idRessource->add($idRessource);
            $idRessource->setIdUser($this);
        }

        return $this;
    }

    public function removeIdRessource(Ressources $idRessource): static
    {
        if ($this->idRessource->removeElement($idRessource)) {
            // set the owning side to null (unless already changed)
            if ($idRessource->getIdUser() === $this) {
                $idRessource->setIdUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Employes>
     */
    public function getIdEmploye(): Collection
    {
        return $this->idEmploye;
    }

    public function addIdEmploye(Employes $idEmploye): static
    {
        if (!$this->idEmploye->contains($idEmploye)) {
            $this->idEmploye->add($idEmploye);
            $idEmploye->setIdUser($this);
        }

        return $this;
    }

    public function removeIdEmploye(Employes $idEmploye): static
    {
        if ($this->idEmploye->removeElement($idEmploye)) {
            // set the owning side to null (unless already changed)
            if ($idEmploye->getIdUser() === $this) {
                $idEmploye->setIdUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Infrastructures>
     */
    public function getIdInfrastructure(): Collection
    {
        return $this->IdInfrastructure;
    }

    public function addIdInfrastructure(Infrastructures $idInfrastructure): static
    {
        if (!$this->IdInfrastructure->contains($idInfrastructure)) {
            $this->IdInfrastructure->add($idInfrastructure);
            $idInfrastructure->setIdUser($this);
        }

        return $this;
    }

    public function removeIdInfrastructure(Infrastructures $idInfrastructure): static
    {
        if ($this->IdInfrastructure->removeElement($idInfrastructure)) {
            // set the owning side to null (unless already changed)
            if ($idInfrastructure->getIdUser() === $this) {
                $idInfrastructure->setIdUser(null);
            }
        }

        return $this;
    }


    /**
     * @return Collection<int, Produit>
     */
    public function getProduits(): Collection
    {
        return $this->produits;
    }

    public function addProduit(Produit $produit): static
    {
        if (!$this->produits->contains($produit)) {
            $this->produits->add($produit);
            $produit->setIdVendeur($this);
        }

        return $this;
    }

    public function removeProduit(Produit $produit): static
    {
        if ($this->produits->removeElement($produit)) {
            // set the owning side to null (unless already changed)
            if ($produit->getIdVendeur() === $this) {
                $produit->setIdVendeur(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Commande>
     */
    public function getCommandes(): Collection
    {
        return $this->commandes;
    }

    public function addCommande(Commande $commande): static
    {
        if (!$this->commandes->contains($commande)) {
            $this->commandes->add($commande);
            $commande->setIdAcheteur($this);
        }

        return $this;
    }

    public function removeCommande(Commande $commande): static
    {
        if ($this->commandes->removeElement($commande)) {
            // set the owning side to null (unless already changed)
            if ($commande->getIdAcheteur() === $this) {
                $commande->setIdAcheteur(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Equipements>
     */
    public function getEquipements(): Collection
    {
        return $this->equipements;
    }

    public function addEquipement(Equipements $equipement): static
    {
        if (!$this->equipements->contains($equipement)) {
            $this->equipements->add($equipement);
            $equipement->setIdUserP($this);
        }

        return $this;
    }

    public function removeEquipement(Equipements $equipement): static
    {
        if ($this->equipements->removeElement($equipement)) {
            // set the owning side to null (unless already changed)
            if ($equipement->getIdUserP() === $this) {
                $equipement->setIdUserP(null);
            }
        }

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
            $reservation->setUser($this);
        }

        return $this;
    }

    public function removeReservation(Reservations $reservation): static
    {
        if ($this->reservations->removeElement($reservation)) {
            // set the owning side to null (unless already changed)
            if ($reservation->getUser() === $this) {
                $reservation->setUser(null);
            }
        }

        return $this;
    }

    /**
     * @return Collection<int, Notification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    public function addNotification(Notification $notification): static
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setUser($this);
        }

        return $this;
    }

    public function removeNotification(Notification $notification): static
    {
        if ($this->notifications->removeElement($notification)) {
            // set the owning side to null (unless already changed)
            if ($notification->getUser() === $this) {
                $notification->setUser(null);
            }
        }

        return $this;
    }
}
