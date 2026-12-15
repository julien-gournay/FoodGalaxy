<?php

namespace App\Entity;

use App\Repository\OrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Domain\InvalidTransition;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'customer_order')]
class Order
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $customer;

    #[ORM\ManyToOne(targetEntity: Restaurant::class)]
    #[ORM\JoinColumn(nullable: false)]
    private Restaurant $restaurant;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(enumType: OrderStatus::class, options: ['default' => 'pending'])]
    private OrderStatus $status = OrderStatus::Pending;

    /** Instructions du client (allergies, sonnette…). */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $note = null;

    /** Temps de préparation annoncé par le restaurant à l'acceptation. */
    #[ORM\Column(nullable: true)]
    private ?int $prepMinutes = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $acceptedAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $statusChangedAt = null;

    /** R-15 : une commande est composée de lignes. */
    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderLine::class, cascade: ['persist'])]
    private Collection $lines;

    public function __construct(User $customer, Restaurant $restaurant, \DateTimeImmutable $createdAt)
    {
        $this->customer = $customer;
        $this->restaurant = $restaurant;
        $this->createdAt = $createdAt;
        $this->lines = new ArrayCollection();
    }

    public function getId(): ?int { return $this->id; }

    public function getStatus(): OrderStatus { return $this->status; }
    public function getNote(): ?string { return $this->note; }
    public function setNote(?string $note): static
    {
        $note = $note === null ? '' : trim($note);
        $this->note = $note === '' ? null : mb_substr($note, 0, 255);

        return $this;
    }
    public function getPrepMinutes(): ?int { return $this->prepMinutes; }
    public function getAcceptedAt(): ?\DateTimeImmutable { return $this->acceptedAt; }
    public function getStatusChangedAt(): \DateTimeImmutable { return $this->statusChangedAt ?? $this->createdAt; }

    /** Heure estimée de fin de préparation (annoncée à l'acceptation). */
    public function getEstimatedReadyAt(): ?\DateTimeImmutable
    {
        return $this->acceptedAt && $this->prepMinutes ? $this->acceptedAt->modify("+{$this->prepMinutes} minutes") : null;
    }

    /**
     * Fait avancer la commande dans son cycle de vie.
     *
     * @throws InvalidTransition
     */
    public function transitionTo(OrderStatus $to, \DateTimeImmutable $now, ?int $prepMinutes = null): void
    {
        if (!$this->status->canBecome($to)) {
            throw InvalidTransition::from($this->status, $to);
        }
        if ($to === OrderStatus::Preparing) {
            if ($prepMinutes === null || $prepMinutes < 5 || $prepMinutes > 120) {
                throw InvalidTransition::prepTimeRequired();
            }
            $this->prepMinutes = $prepMinutes;
            $this->acceptedAt = $now;
        }
        $this->status = $to;
        $this->statusChangedAt = $now;
    }

    public function getCustomer(): User { return $this->customer; }
    public function getRestaurant(): Restaurant { return $this->restaurant; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    /** @return Collection<int, OrderLine> */
    public function getLines(): Collection { return $this->lines; }

    public function addLine(Product $product, int $quantity): OrderLine
    {
        // R-16 : on fige le prix du jour dans la ligne.
        $line = new OrderLine($this, $product, $quantity, $this->createdAt);
        $this->lines->add($line);

        return $line;
    }

    public function getTotalCents(): int
    {
        return array_sum($this->lines->map(fn (OrderLine $l) => $l->getSubtotalCents())->toArray());
    }
}
