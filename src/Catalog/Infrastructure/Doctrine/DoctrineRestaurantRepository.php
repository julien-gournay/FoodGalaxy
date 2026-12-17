<?php

namespace App\Catalog\Infrastructure\Doctrine;

use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineRestaurantRepository implements RestaurantRepository
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function findAllByName(): array
    {
        return $this->em->getRepository(Restaurant::class)->findBy([], ['name' => 'ASC']);
    }

    public function findOpen(?string $cuisine = null, ?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable();
        $criteria = ['open' => true];
        if ($cuisine) {
            $criteria['cuisineType'] = $cuisine;
        }

        return array_values(array_filter(
            $this->em->getRepository(Restaurant::class)->findBy($criteria, ['name' => 'ASC']),
            fn (Restaurant $r) => $r->isOpenAt($now), // horaires d'ouverture
        ));
    }

    public function save(Restaurant $restaurant): void
    {
        $this->em->persist($restaurant);
        $this->em->flush();
    }
}
