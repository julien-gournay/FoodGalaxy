<?php

namespace App\Repository;

use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\Restaurant;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Order> */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Order::class);
    }

    /** R-17 : un client ne voit que ses propres commandes. @return list<Order> */
    public function findForCustomer(User $customer): array
    {
        return $this->findBy(['customer' => $customer], ['createdAt' => 'DESC', 'id' => 'DESC']);
    }

    /** R-18 : un restaurateur ne voit que les commandes de son restaurant. @return list<Order> */
    public function findForRestaurant(Restaurant $restaurant): array
    {
        return $this->findBy(['restaurant' => $restaurant], ['createdAt' => 'DESC', 'id' => 'DESC']);
    }

    public function countPending(Restaurant $restaurant): int
    {
        return $this->count(['restaurant' => $restaurant, 'status' => OrderStatus::Pending]);
    }
}
