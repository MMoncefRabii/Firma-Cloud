<?php

namespace App\Entity;

use App\Repository\ProduitRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ProduitRepository::class)]
class Produit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 25)]
    private ?string $nomProduit = null;

    
    #[ORM\Column(length: 255)]
    private ?string $descriptionProduit = null;

    #[ORM\Column(length: 25)]
    private ?string $categorieCommande = null;

    #[ORM\Column]
    private ?float $prixUnitaire = null;

    #[ORM\Column]
    private ?int $quantiteProduit = null;

    #[ORM\Column(options: ['default' => false])]
    private bool $stockZeroNotified = false;

    #[ORM\Column(length: 10)]

    private ?string $uniteQuantiteCommande = null;

    #[ORM\ManyToOne(targetEntity: User::class,inversedBy: 'produits')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $idVendeur = null;

    /**
     * @var Collection<int, CommandeProduit>
     */
    #[ORM\OneToMany(targetEntity: CommandeProduit::class, mappedBy: 'idProduit', orphanRemoval: true)]
    private Collection $commandeProduits;

    #[ORM\Column(length: 255)]
    private ?string $image = null;

    /**
     * @var Collection<int, Promotion>
     */
   
    public function __construct()
    {
        $this->commandeProduits = new ArrayCollection();
        $this->image = 'default_image.png';
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomProduit(): ?string
    {
        return $this->nomProduit;
    }

    public function setNomProduit(string $nomProduit): static
    {
        $this->nomProduit = $nomProduit;

        return $this;
    }

    public function getDescriptionProduit(): ?string
    {
        return $this->descriptionProduit;
    }

    public function setDescriptionProduit(string $descriptionProduit): static
    {
        $this->descriptionProduit = $descriptionProduit;

        return $this;
    }

    public function getCategorieCommande(): ?string
    {
        return $this->categorieCommande;
    }

    public function setCategorieCommande(string $categorieCommande): static
    {
        $this->categorieCommande = $categorieCommande;

        return $this;
    }

    public function getPrixUnitaire(): ?float
    {
        return $this->prixUnitaire;
    }

    public function setPrixUnitaire(float $prixUnitaire): static
    {
        $this->prixUnitaire = $prixUnitaire;

        return $this;
    }

    public function getQuantiteProduit(): ?int
    {
        return $this->quantiteProduit;
    }

    public function setQuantiteProduit(int $quantiteProduit): static
    {
        $this->quantiteProduit = $quantiteProduit;

        return $this;
    }

    public function isStockZeroNotified(): bool
    {
        return $this->stockZeroNotified;
    }

    public function setStockZeroNotified(bool $stockZeroNotified): static
    {
        $this->stockZeroNotified = $stockZeroNotified;

        return $this;
    }

    public function getUniteQuantiteCommande(): ?string
    {
        return $this->uniteQuantiteCommande;
    }

    public function setUniteQuantiteCommande(string $uniteQuantiteCommande): static
    {
        $this->uniteQuantiteCommande = $uniteQuantiteCommande;

        return $this;
    }

    public function getIdVendeur(): ?User
    {
        return $this->idVendeur;
    }

    public function setIdVendeur(?User $idVendeur): static
    {
        $this->idVendeur = $idVendeur;

        return $this;
    }

    /**
     * @return Collection<int, CommandeProduit>
     */
    public function getCommandeProduits(): Collection
    {
        return $this->commandeProduits;
    }

    public function addCommandeProduit(CommandeProduit $commandeProduit): static
    {
        if (!$this->commandeProduits->contains($commandeProduit)) {
            $this->commandeProduits->add($commandeProduit);
            $commandeProduit->setIdProduit($this);
        }

        return $this;
    }

    public function removeCommandeProduit(CommandeProduit $commandeProduit): static
    {
        if ($this->commandeProduits->removeElement($commandeProduit)) {
            // set the owning side to null (unless already changed)
            if ($commandeProduit->getIdProduit() === $this) {
                $commandeProduit->setIdProduit(null);
            }
        }

        return $this;
    }

    public function getImage(): ?string
    {
        return $this->image;
    }

    public function setImage(string $image): static
    {
        $this->image = $image;

        return $this;
    }

    /**
     * @return Collection<int, Promotion>
     */



     // Nouvelle méthode pour vérifier si le produit est en rupture de stock
     public function isOutOfStock(): bool
     {
         return $this->quantiteProduit <= 0;
     }
 
     // Nouvelle méthode pour vérifier si le produit est disponible
     public function isAvailable(): bool
     {
         return $this->quantiteProduit > 0;
     }
 
     // Nouvelle méthode pour réduire la quantité du produit après une commande
     public function reduceStock(int $quantity): void
     {
         if ($quantity > $this->quantiteProduit) {
             throw new \InvalidArgumentException("La quantité demandée dépasse la quantité disponible.");
         }
 
         $this->quantiteProduit -= $quantity;
 
         // Si la quantité atteint 0, notifier le vendeur
         if ($this->isOutOfStock()) {
             $this->notifyVendeur();
         }
     }
 
     // Nouvelle méthode pour réapprovisionner le produit
     public function restock(int $quantity): void
     {
         if ($quantity <= 0) {
             throw new \InvalidArgumentException("La quantité doit être supérieure à 0.");
         }
 
         $this->quantiteProduit += $quantity;
     }
 
     // Nouvelle méthode pour notifier le vendeur (optionnel)
     private function notifyVendeur(): void
     {
         $vendeur = $this->getIdVendeur();
         if ($vendeur) {
             // Envoyer une notification au vendeur (par exemple, un email)
             // Vous pouvez utiliser un service de notification ici
             $message = "Le produit '{$this->getNomProduit()}' est en rupture de stock. Veuillez réapprovisionner.";
             // Exemple : $this->notificationService->sendNotification($vendeur->getEmail(), $message);
         }
     }

    }
