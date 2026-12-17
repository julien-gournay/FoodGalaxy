<?php

namespace App\Shared\UI\Twig;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Ordering\Domain\OrderRepository;
use App\Ordering\Application\CartService;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class AppExtension extends AbstractExtension
{
    public function __construct(
        private readonly CartService $cart,
        private readonly Security $security,
        private readonly OrderRepository $orders,
    ) {
    }

    public function getFilters(): array
    {
        return [new TwigFilter('price', $this->price(...))];
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('cart_count', $this->cart->count(...)),
            new TwigFunction('cart_total', $this->cart->getTotalCents(...)),
            new TwigFunction('pending_orders', $this->pendingOrders(...)),
            new TwigFunction('cuisine_photo', Restaurant::cuisinePhoto(...)),
        ];
    }

    /** Nombre de nouvelles commandes à traiter (restaurateur connecté), sinon 0. */
    public function pendingOrders(): int
    {
        $user = $this->security->getUser();
        $restaurant = $user instanceof User ? $user->getRestaurant() : null;

        return $restaurant ? $this->orders->countPending($restaurant) : 0;
    }

    /** 1250 → « 12,50 € » */
    public function price(int $cents): string
    {
        return number_format($cents / 100, 2, ',', "\u{202F}") . "\u{00A0}€";
    }
}
