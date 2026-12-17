<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;

/** US-08 : masquer / réafficher un produit en rupture (R-12). */
final class ToggleProductAvailability
{
    public function __construct(private readonly ProductRepository $products)
    {
    }

    public function __invoke(Product $product): void
    {
        $product->setAvailable(!$product->isAvailable());
        $this->products->save($product);
    }
}
