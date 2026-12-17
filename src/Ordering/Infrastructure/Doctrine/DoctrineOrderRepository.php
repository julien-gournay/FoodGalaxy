<?php

namespace App\Ordering\Infrastructure\Doctrine;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Ordering\Domain\OrderStatus;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineOrderRepository implements OrderRepository
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function findForCustomer(User $customer): array
    {
        return $this->em->getRepository(Order::class)->findBy(['customer' => $customer], ['createdAt' => 'DESC', 'id' => 'DESC']);
    }

    public function findForRestaurant(Restaurant $restaurant): array
    {
        return $this->em->getRepository(Order::class)->findBy(['restaurant' => $restaurant], ['createdAt' => 'DESC', 'id' => 'DESC']);
    }

    public function countPending(Restaurant $restaurant): int
    {
        return $this->em->getRepository(Order::class)->count(['restaurant' => $restaurant, 'status' => OrderStatus::Pending]);
    }

    public function findPending(Restaurant $restaurant): array
    {
        return $this->em->getRepository(Order::class)->findBy(['restaurant' => $restaurant, 'status' => OrderStatus::Pending], ['id' => 'DESC']);
    }

    public function save(Order $order): void
    {
        $this->em->persist($order);
        $this->em->flush();
    }
}
