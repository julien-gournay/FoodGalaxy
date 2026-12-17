<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;

/** Valide un panier et le transforme en commande (US-13). Aucune dépendance à Doctrine ni à la session. */
final class OrderFactory
{
    /**
     * @param list<array{product: Product, quantity: int}> $items
     *
     * @throws OrderRefused
     */
    public function create(User $customer, Restaurant $restaurant, array $items, ?\DateTimeImmutable $now = null, ?string $note = null): Order
    {
        $now ??= new \DateTimeImmutable();
        if ($items === []) {
            throw OrderRefused::emptyCart();
        }
        if (!$restaurant->isOpenAt($now)) { // R-05 (interrupteur + horaires)
            throw OrderRefused::restaurantClosed($restaurant->getName());
        }

        $total = 0;
        foreach ($items as ['product' => $product, 'quantity' => $quantity]) {
            if ($product->getRestaurant() !== $restaurant) { // R-13
                throw OrderRefused::otherRestaurant();
            }
            if (!$product->isAvailable()) { // R-12
                throw OrderRefused::productUnavailable($product->getName());
            }
            $total += $product->getPriceCents() * $quantity;
        }

        if ($total < $restaurant->getMinimumOrderCents()) { // R-14
            throw OrderRefused::minimumNotReached($restaurant->getMinimumOrderCents(), $total);
        }

        $order = new Order($customer, $restaurant, $now);
        $order->setNote($note);
        foreach ($items as ['product' => $product, 'quantity' => $quantity]) {
            $order->addLine($product, $quantity);
        }

        return $order;
    }
}
