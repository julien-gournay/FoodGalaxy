<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
class Product
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Restaurant::class, inversedBy: 'products')]
    #[ORM\JoinColumn(nullable: false)]
    private Restaurant $restaurant;

    #[ORM\Column(length: 150)]
    #[Assert\NotBlank(message: 'Le nom est obligatoire.')]
    private string $name = '';

    #[ORM\Column(type: 'text')]
    #[Assert\NotBlank(message: 'La description est obligatoire.')]
    private string $description = '';

    /** R-10 : prix en € TTC, au centime près (stocké en centimes). */
    #[ORM\Column]
    #[Assert\Positive(message: 'Le prix doit être supérieur à 0.')]
    private int $priceCents = 0;

    /** R-11 : obligatoire, une des 4 rubriques. */
    #[ORM\Column(enumType: ProductCategory::class)]
    #[Assert\NotNull(message: 'Choisis une rubrique.')]
    private ?ProductCategory $category = null;

    /** R-12 : un produit en rupture est masqué et non commandable. */
    #[ORM\Column]
    private bool $available = true;

    /** Photo du plat (chemin relatif à /public/img/ ou /public/uploads/). */
    #[ORM\Column(length: 255, nullable: true)]
    private ?string $image = null;

    public function __construct(Restaurant $restaurant)
    {
        $this->restaurant = $restaurant;
    }

    public function getId(): ?int { return $this->id; }
    public function getRestaurant(): Restaurant { return $this->restaurant; }

    public function getName(): string { return $this->name; }
    public function setName(string $name): static { $this->name = $name; return $this; }

    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): static { $this->description = $description; return $this; }

    public function getPriceCents(): int { return $this->priceCents; }
    public function setPriceCents(int $priceCents): static { $this->priceCents = $priceCents; return $this; }

    public function getCategory(): ?ProductCategory { return $this->category; }
    public function setCategory(?ProductCategory $category): static { $this->category = $category; return $this; }

    public function getImage(): ?string { return $this->image; }
    public function setImage(?string $image): static { $this->image = $image; return $this; }

    public function isAvailable(): bool { return $this->available; }
    public function setAvailable(bool $available): static { $this->available = $available; return $this; }
}
