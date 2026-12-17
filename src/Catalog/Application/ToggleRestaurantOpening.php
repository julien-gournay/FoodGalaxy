<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;

/** US-04 : interrupteur ouvert / fermé. Retourne le nouvel état. */
final class ToggleRestaurantOpening
{
    public function __construct(private readonly RestaurantRepository $restaurants)
    {
    }

    public function __invoke(Restaurant $restaurant): bool
    {
        $restaurant->setOpen(!$restaurant->isOpen());
        $this->restaurants->save($restaurant);

        return $restaurant->isOpen();
    }
}
