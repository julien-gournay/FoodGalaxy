<?php

namespace App\Catalog\Domain;

use Doctrine\ORM\Mapping as ORM;

/** Un créneau d'ouverture : un jour de la semaine (1 = lundi … 7 = dimanche) et une plage « HH:MM ». */
#[ORM\Entity]
class OpeningSlot
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Restaurant::class, inversedBy: 'slots')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Restaurant $restaurant;

    #[ORM\Column(type: 'smallint')]
    private int $dayOfWeek;

    #[ORM\Column(length: 5)]
    private string $opensAt;

    #[ORM\Column(length: 5)]
    private string $closesAt;

    public function __construct(Restaurant $restaurant, int $dayOfWeek, string $opensAt, string $closesAt)
    {
        $this->restaurant = $restaurant;
        $this->dayOfWeek = $dayOfWeek;
        $this->opensAt = $opensAt;
        $this->closesAt = $closesAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getDayOfWeek(): int { return $this->dayOfWeek; }
    public function getOpensAt(): string { return $this->opensAt; }
    public function getClosesAt(): string { return $this->closesAt; }

    public function contains(string $time): bool
    {
        return $this->opensAt <= $time && $time < $this->closesAt;
    }
}
