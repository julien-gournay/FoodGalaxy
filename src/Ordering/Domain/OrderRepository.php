<?php

namespace App\Ordering\Domain;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;

/** Port de persistance des commandes (implémenté dans Infrastructure). */
interface OrderRepository
{
    /** R-17 : un client ne voit que ses propres commandes. @return list<Order> */
    public function findForCustomer(User $customer): array;

    /** R-18 : un restaurateur ne voit que les commandes de son restaurant. @return list<Order> */
    public function findForRestaurant(Restaurant $restaurant): array;

    public function countPending(Restaurant $restaurant): int;

    /** @return list<Order> les commandes à confirmer, la plus récente d'abord */
    public function findPending(Restaurant $restaurant): array;

    /** Enregistre une commande (nouvelle ou modifiée). */
    public function save(Order $order): void;
}
