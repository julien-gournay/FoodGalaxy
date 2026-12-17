<?php

namespace App\Catalog\UI\Http;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Ordering\Domain\OrderRepository;
use App\Catalog\Domain\RestaurantRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /** US-10 : les restaurants ouverts (R-06). Admin et restaurateur sont renvoyés vers leur espace. */
    #[Route('/', name: 'app_home')]
    public function index(Request $request, RestaurantRepository $restaurants, OrderRepository $orders): Response
    {
        $user = $this->getUser();
        if ($user instanceof User) {
            if ($user->isAdmin()) {
                return $this->redirectToRoute('admin_restaurants');
            }
            if ($user->isRestaurateur()) {
                return $this->redirectToRoute('pro_dashboard');
            }
        }

        $cuisine = $request->query->getString('cuisine') ?: null;

        // « Commander à nouveau » : derniers restaurants (encore ouverts) où ce client a commandé.
        $reorder = [];
        if ($user instanceof User && $user->isCustomer()) {
            foreach ($orders->findForCustomer($user) as $order) {
                $r = $order->getRestaurant();
                if ($r->isOpenAt(new \DateTimeImmutable()) && !isset($reorder[$r->getId()])) {
                    $reorder[$r->getId()] = $order;
                }
            }
            $reorder = array_slice(array_values($reorder), 0, 6);
        }

        return $this->render('restaurant/index.html.twig', [
            'restaurants' => $restaurants->findOpen($cuisine),
            'cuisines' => Restaurant::CUISINES,
            'current' => $cuisine,
            'reorder' => $reorder,
        ]);
    }

    /** US-11 : la carte d'un restaurant, par rubrique, sans produits masqués. */
    #[Route('/restaurants/{id}', name: 'app_restaurant', requirements: ['id' => '\d+'])]
    public function show(Restaurant $restaurant): Response
    {
        if (!$restaurant->isOpenAt(new \DateTimeImmutable())) { // R-06 (interrupteur + horaires)
            throw $this->createNotFoundException();
        }

        return $this->render('restaurant/show.html.twig', [
            'restaurant' => $restaurant,
            'slot' => $restaurant->currentSlot(new \DateTimeImmutable()),
            'menu' => $restaurant->getMenu(),
        ]);
    }
}
