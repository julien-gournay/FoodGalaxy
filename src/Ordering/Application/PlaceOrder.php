<?php

namespace App\Ordering\Application;

use App\Identity\Domain\User;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderFactory;
use App\Ordering\Domain\OrderRefused;
use App\Ordering\Domain\OrderRepository;

/** US-13 : valider le panier du client et en faire une commande. */
final class PlaceOrder
{
    public function __construct(
        private readonly CartService $cart,
        private readonly OrderFactory $factory,
        private readonly OrderRepository $orders,
    ) {
    }

    /** @throws OrderRefused */
    public function __invoke(User $customer, ?string $note = null): Order
    {
        $restaurant = $this->cart->getRestaurant() ?? throw OrderRefused::emptyCart();
        $order = $this->factory->create($customer, $restaurant, $this->cart->getItems(), null, $note);

        $this->orders->save($order);
        $this->cart->clear();

        return $order;
    }
}
