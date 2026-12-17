<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Product;
use Doctrine\ORM\Mapping as ORM;

/**
 * R-15 : une ligne contient la date, le produit, la quantité et le prix unitaire.
 * R-16 : le prix unitaire (et le nom) sont copiés au moment de la commande.
 */
#[ORM\Entity]
class OrderLine
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Order::class, inversedBy: 'lines')]
    #[ORM\JoinColumn(nullable: false)]
    private Order $order;

    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Product $product;

    #[ORM\Column(length: 150)]
    private string $productName;

    #[ORM\Column]
    private int $quantity;

    #[ORM\Column]
    private int $unitPriceCents;

    #[ORM\Column]
    private \DateTimeImmutable $orderedAt;

    public function __construct(Order $order, Product $product, int $quantity, \DateTimeImmutable $orderedAt)
    {
        $this->order = $order;
        $this->product = $product;
        $this->productName = $product->getName();
        $this->quantity = $quantity;
        $this->unitPriceCents = $product->getPriceCents();
        $this->orderedAt = $orderedAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getProduct(): ?Product { return $this->product; }
    public function getProductName(): string { return $this->productName; }
    public function getQuantity(): int { return $this->quantity; }
    public function getUnitPriceCents(): int { return $this->unitPriceCents; }
    public function getOrderedAt(): \DateTimeImmutable { return $this->orderedAt; }
    public function getSubtotalCents(): int { return $this->unitPriceCents * $this->quantity; }
}
