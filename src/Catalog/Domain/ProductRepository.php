<?php

namespace App\Catalog\Domain;

/** Port de persistance des produits (implémenté dans Infrastructure). */
interface ProductRepository
{
    public function find(int $id): ?Product;

    /** Enregistre les modifications d'un produit (nouveau ou existant). */
    public function save(Product $product): void;
}
