<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;
use App\Identity\Application\EmailAlreadyUsed;
use App\Identity\Application\RegisterAccount;

/** US-03 : l'admin crée un restaurant avec le compte de son restaurateur (R-01, R-02). */
final class CreateRestaurant
{
    public function __construct(
        private readonly RegisterAccount $accounts,
        private readonly RestaurantRepository $restaurants,
    ) {
    }

    /** @throws EmailAlreadyUsed */
    public function __invoke(Restaurant $restaurant, string $ownerEmail, string $ownerFirstName, string $ownerLastName, string $ownerPassword): void
    {
        $owner = $this->accounts->newRestaurateur($ownerEmail, $ownerFirstName, $ownerLastName, $ownerPassword, $restaurant->getAddress());
        $restaurant->setOwner($owner);
        $this->restaurants->save($restaurant); // le restaurateur suit (cascade persist)
    }
}
