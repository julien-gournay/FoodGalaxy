<?php

namespace App\Ordering\UI\Http;

use App\Identity\Domain\User;
use App\Ordering\Application\RestaurantStats;
use App\Ordering\Domain\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Tableau de bord du restaurateur : activité du jour et de la semaine, plats les plus vendus, dernières commandes. */
final class ProDashboardController extends AbstractController
{
    #[Route('/pro', name: 'pro_dashboard')]
    public function dashboard(OrderRepository $orders, RestaurantStats $stats, #[CurrentUser] User $user): Response
    {
        $restaurant = $user->getRestaurant() ?? throw $this->createAccessDeniedException('Aucun restaurant rattaché à ce compte.');
        $all = $orders->findForRestaurant($restaurant);
        $now = new \DateTimeImmutable();

        return $this->render('pro/dashboard.html.twig', [
            'restaurant' => $restaurant,
            'stats' => $stats->compute($all, $now),
            'latest' => array_slice($all, 0, 5),
            'now' => $now,
            'slot' => $restaurant->currentSlot($now),
        ]);
    }
}
