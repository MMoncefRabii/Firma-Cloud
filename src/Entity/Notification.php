<?php

namespace App\Entity;

use App\Repository\NotificationRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationRepository::class)]
class Notification
{
    public const EVENT_LEGACY = 'legacy';
    public const EVENT_RESERVATION_CREATED = 'reservation.created';
    public const EVENT_RESERVATION_ACCEPTED = 'reservation.accepted';
    public const EVENT_RESERVATION_REJECTED = 'reservation.rejected';
    public const EVENT_RESERVATION_CANCELLED = 'reservation.cancelled';
    public const EVENT_EQUIPMENT_UNAVAILABLE = 'equipment.unavailable';
    public const EVENT_PURCHASE_CREATED = 'purchase.created';
    public const EVENT_RECORD_CREATED = 'record.created';
    public const EVENT_RECORD_UPDATED = 'record.updated';
    public const EVENT_RECORD_DELETED = 'record.deleted';
    public const EVENT_STOCK_EXHAUSTED = 'stock.exhausted';
    public const EVENT_STOCK_CART_THRESHOLD = 'stock.cart_threshold';

    public const CATEGORY_GENERAL = 'general';
    public const CATEGORY_RESERVATION = 'reservation';
    public const CATEGORY_EQUIPMENT = 'equipment';
    public const CATEGORY_MARKETPLACE = 'marketplace';

    public const SEVERITY_LOW = 'low';
    public const SEVERITY_MEDIUM = 'medium';
    public const SEVERITY_CRITICAL = 'critical';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'notifications')]
    #[ORM\JoinColumn(onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(length: 255)]
    private ?string $message = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column]
    private ?bool $viewed = null;

    #[ORM\Column(length: 80)]
    private string $eventType = self::EVENT_LEGACY;

    #[ORM\Column(length: 40)]
    private string $category = self::CATEGORY_GENERAL;

    #[ORM\Column(length: 16)]
    private string $severity = self::SEVERITY_MEDIUM;

    #[ORM\ManyToOne(inversedBy: 'notifications')]
    private ?Reservations $reservation = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(onDelete: 'SET NULL')]
    private ?Produit $product = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getMessage(): ?string
    {
        return $this->message;
    }

    public function setMessage(string $message): static
    {
        $this->message = $message;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function isViewed(): ?bool
    {
        return $this->viewed;
    }

    public function setViewed(bool $viewed): static
    {
        $this->viewed = $viewed;

        return $this;
    }

    public function getEventType(): string
    {
        return $this->eventType;
    }

    public function setEventType(string $eventType): static
    {
        $this->eventType = $eventType;

        return $this;
    }

    public function getCategory(): string
    {
        return $this->category;
    }

    public function setCategory(string $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getSeverity(): string
    {
        return $this->severity;
    }

    public function setSeverity(string $severity): static
    {
        $this->severity = $severity;

        return $this;
    }

    public function getReservation(): ?Reservations
    {
        return $this->reservation;
    }

    public function setReservation(?Reservations $reservation): static
    {
        $this->reservation = $reservation;

        return $this;
    }

    public function getProduct(): ?Produit
    {
        return $this->product;
    }

    public function setProduct(?Produit $product): static
    {
        $this->product = $product;

        return $this;
    }
}
