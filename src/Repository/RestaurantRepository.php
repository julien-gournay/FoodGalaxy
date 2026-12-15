<?php

namespace App\Repository;

use App\Entity\Restaurant;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Restaurant> */
class RestaurantRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Restaurant::class);
    }

    /**
     * R-06 : le client ne voit que les restaurants ouverts.
     *
     * @return list<Restaurant>
     */
    public function findOpen(?string $cuisine = null, ?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable();
        $criteria = ['open' => true];
        if ($cuisine) {
            $criteria['cuisineType'] = $cuisine;
        }

        return array_values(array_filter(
            $this->findBy($criteria, ['name' => 'ASC']),
            fn (Restaurant $r) => $r->isOpenAt($now), // horaires d'ouverture
        ));
    }
}
