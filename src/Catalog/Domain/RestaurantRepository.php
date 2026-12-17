<?php

namespace App\Catalog\Domain;

/** Port de persistance des restaurants (implémenté dans Infrastructure). */
interface RestaurantRepository
{
    /** @return list<Restaurant> tous les restaurants, par nom */
    public function findAllByName(): array;

    /**
     * R-06 : le client ne voit que les restaurants ouverts.
     *
     * @return list<Restaurant>
     */
    public function findOpen(?string $cuisine = null, ?\DateTimeImmutable $now = null): array;

    /** Enregistre les modifications d'un restaurant (nouveau ou existant). */
    public function save(Restaurant $restaurant): void;
}
