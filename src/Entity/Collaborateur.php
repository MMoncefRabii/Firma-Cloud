<?php

namespace App\Entity;

use App\Repository\CollaborateurRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CollaborateurRepository::class)]
class Collaborateur
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, minMessage: "Le nom doit contenir au moins 3 caractères.")]
    private ?string $nomCollaborateur = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 3, minMessage: "Le prénom doit contenir au moins 3 caractères.")]
    private ?string $prenomCollaborateur = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank]
    #[Assert\Email(message: "L'email '{{ value }}' n'est pas valide.")]
    private ?string $emailCollaborateur = null;

    #[ORM\Column(length: 20)]
    #[Assert\NotBlank]
    #[Assert\Regex(pattern: "/^\d{8}$/", message: "Le numéro de téléphone doit contenir exactement 8 chiffres.")]
    private ?string $telephoneCollaborateur = null;

    #[ORM\Column(length: 50)]
    #[Assert\NotBlank]
    #[Assert\Length(min: 8, minMessage: "L'adresse doit contenir au moins 8 caractères.")]
    private ?string $adresseCollaborateur = null;

    #[ORM\Column(length: 30)]
    #[Assert\NotBlank]
    #[Assert\Choice(choices: ["Expert en agriculture", "Agent de maintenance", "Investisseur"], message: "Le type de collaborateur doit être 'Expert en agriculture', 'Agent de maintenance' ou 'Investisseur'.")]
    private ?string $typeCollaborateur = null;
    
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getNomCollaborateur(): ?string
    {
        return $this->nomCollaborateur;
    }

    public function setNomCollaborateur(string $nomCollaborateur): static
    {
        $this->nomCollaborateur = $nomCollaborateur;

        return $this;
    }

    public function getPrenomCollaborateur(): ?string
    {
        return $this->prenomCollaborateur;
    }

    public function setPrenomCollaborateur(string $prenomCollaborateur): static
    {
        $this->prenomCollaborateur = $prenomCollaborateur;

        return $this;
    }

    public function getEmailCollaborateur(): ?string
    {
        return $this->emailCollaborateur;
    }

    public function setEmailCollaborateur(string $emailCollaborateur): static
    {
        $this->emailCollaborateur = $emailCollaborateur;

        return $this;
    }

    public function getTelephoneCollaborateur(): ?string
    {
        return $this->telephoneCollaborateur;
    }

    public function setTelephoneCollaborateur(string $telephoneCollaborateur): static
    {
        $this->telephoneCollaborateur = $telephoneCollaborateur;

        return $this;
    }

    public function getAdresseCollaborateur(): ?string
    {
        return $this->adresseCollaborateur;
    }

    public function setAdresseCollaborateur(string $adresseCollaborateur): static
    {
        $this->adresseCollaborateur = $adresseCollaborateur;

        return $this;
    }

    public function getTypeCollaborateur(): ?string
    {
        return $this->typeCollaborateur;
    }

    public function setTypeCollaborateur(string $typeCollaborateur): static
    {
        $this->typeCollaborateur = $typeCollaborateur;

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
}
