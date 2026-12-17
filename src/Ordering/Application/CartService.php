<?php

namespace App\Service;

use App\Domain\OrderRefused;
use App\Entity\Product;
use App\Entity\Restaurant;
use App\Repository\ProductRepository;
use Symfony\Component\HttpFoundation\RequestStack;

/** Panier stocké en session : un seul restaurant à la fois (R-13). */
class CartService
{
    private const KEY = 'cart';

    public function __construct(
        private readonly RequestStack $requests,
        private readonly ProductRepository $products,
    ) {
    }

    /** @throws OrderRefused si le produit vient d'un autre restaurant que celui du panier */
    public function add(Product $product, int $quantity = 1): void
    {
        $current = $this->getRestaurant();
        if ($current !== null && $current->getId() !== $product->getRestaurant()->getId()) {
            throw OrderRefused::otherRestaurant();
        }

        $data = $this->read();
        if ($current === null) { // panier vide ou périmé (produits disparus) : on repart de zéro
            $data['items'] = [];
        }

        $data['restaurant'] = $product->getRestaurant()->getId();
        $data['items'][$product->getId()] = ($data['items'][$product->getId()] ?? 0) + max(1, $quantity);
        $this->write($data);
    }

    public function setQuantity(Product $product, int $quantity): void
    {
        $data = $this->read();
        if ($quantity <= 0) {
            unset($data['items'][$product->getId()]);
        } elseif (isset($data['items'][$product->getId()])) {
            $data['items'][$product->getId()] = min($quantity, 99);
        }
        $this->write($data);
    }

    public function replaceWith(Product $product): void
    {
        $this->clear();
        $this->add($product);
    }

    public function clear(): void
    {
        $this->requests->getSession()->remove(self::KEY);
    }

    /**
     * @return list<array{product: Product, quantity: int}>
     */
    public function getItems(): array
    {
        $items = [];
        foreach ($this->read()['items'] as $id => $quantity) {
            $product = $this->products->find($id);
            if ($product) {
                $items[] = ['product' => $product, 'quantity' => $quantity];
            }
        }

        return $items;
    }

    public function getRestaurant(): ?Restaurant
    {
        $items = $this->getItems();

        return $items ? $items[0]['product']->getRestaurant() : null;
    }

    public function count(): int
    {
        return array_sum($this->read()['items']);
    }

    public function getTotalCents(): int
    {
        return array_sum(array_map(fn (array $i) => $i['product']->getPriceCents() * $i['quantity'], $this->getItems()));
    }

    /** @return array{restaurant: ?int, items: array<int, int>} */
    private function read(): array
    {
        $session = $this->requests->getSession();

        return $session->get(self::KEY, ['restaurant' => null, 'items' => []]);
    }

    private function write(array $data): void
    {
        $session = $this->requests->getSession();
        if ($data['items']) {
            $session->set(self::KEY, $data);
        } else {
            $session->remove(self::KEY);
        }
    }
}
