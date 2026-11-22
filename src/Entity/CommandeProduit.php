<?php

namespace App\Entity;

use App\Repository\CommandeProduitRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommandeProduitRepository::class)]
class CommandeProduit
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'commandeProduits')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Commande $idCommande = null;

    #[ORM\ManyToOne(inversedBy: 'commandeProduits')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Produit $idProduit = null;

    #[ORM\Column]
    private ?int $quantiteCommandeProduit = null;

    #[ORM\Column]
    private ?float $prixCommandeProduit = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getIdCommande(): ?Commande
    {
        return $this->idCommande;
    }

    public function setIdCommande(?Commande $idCommande): static
    {
        $this->idCommande = $idCommande;

        return $this;
    }

    public function getIdProduit(): ?Produit
    {
        return $this->idProduit;
    }

    public function setIdProduit(?Produit $idProduit): static
    {
        $this->idProduit = $idProduit;

        return $this;
    }

    public function getQuantiteCommandeProduit(): ?int
    {
        return $this->quantiteCommandeProduit;
    }

    public function setQuantiteCommandeProduit(int $quantiteCommandeProduit): static
    {
        $this->quantiteCommandeProduit = $quantiteCommandeProduit;

        return $this;
    }

    public function getPrixCommandeProduit(): ?float
    {
        return $this->prixCommandeProduit;
    }

    public function setPrixCommandeProduit(float $prixCommandeProduit): static
    {
        $this->prixCommandeProduit = $prixCommandeProduit;

        return $this;
    }
}
