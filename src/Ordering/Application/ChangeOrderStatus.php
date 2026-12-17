<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\InvalidTransition;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderRepository;
use App\Ordering\Domain\OrderStatus;

/** Accepter (avec un temps de préparation), refuser, marquer prête, terminer. */
final class ChangeOrderStatus
{
    public function __construct(private readonly OrderRepository $orders)
    {
    }

    /** @throws InvalidTransition */
    public function __invoke(Order $order, OrderStatus $to, ?int $prepMinutes = null, ?\DateTimeImmutable $now = null): void
    {
        $order->transitionTo($to, $now ?? new \DateTimeImmutable(), $prepMinutes);
        $this->orders->save($order);
    }
}
