<?php

namespace App\Controller;

use App\Domain\InvalidTransition;
use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\Restaurant;
use App\Entity\User;
use App\Repository\OrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Commandes reçues par le restaurant (US-09, R-18) : liste à gauche, détail et actions à droite. */
#[Route('/pro/commandes')]
final class ProOrderController extends AbstractController
{
    private const TABS = [
        'new' => ['label' => 'Nouvelles', 'statuses' => [OrderStatus::Pending]],
        'active' => ['label' => 'En cours', 'statuses' => [OrderStatus::Preparing, OrderStatus::Ready]],
        'done' => ['label' => 'Historique', 'statuses' => [OrderStatus::Completed, OrderStatus::Rejected]],
    ];

    public function __construct(private readonly OrderRepository $orders, private readonly EntityManagerInterface $em)
    {
    }

    #[Route('', name: 'pro_orders')]
    public function index(Request $request, #[CurrentUser] User $user): Response
    {
        $restaurant = $this->restaurantOf($user);
        $all = $this->orders->findForRestaurant($restaurant);

        $tab = $request->query->getString('tab');
        if (!isset(self::TABS[$tab])) { // par défaut : les nouvelles commandes, sinon celles en cours
            $tab = $this->countIn($all, 'new') ? 'new' : ($this->countIn($all, 'active') ? 'active' : 'done');
        }
        $list = $this->in($all, $tab);

        return $this->renderPage($restaurant, $all, $tab, $list, $list[0] ?? null, false);
    }

    #[Route('/compteur', name: 'pro_orders_counter')]
    public function counter(#[CurrentUser] User $user): JsonResponse
    {
        $restaurant = $this->restaurantOf($user);
        $pending = $this->orders->findBy(['restaurant' => $restaurant, 'status' => OrderStatus::Pending], ['id' => 'DESC']);

        return new JsonResponse(['pending' => count($pending), 'latest' => $pending[0]?->getId()]);
    }

    #[Route('/{id}', name: 'pro_order_show', requirements: ['id' => '\d+'])]
    public function show(Order $order, #[CurrentUser] User $user): Response
    {
        $restaurant = $this->restaurantOf($user);
        $this->assertOwns($restaurant, $order);
        $all = $this->orders->findForRestaurant($restaurant);
        $tab = $this->tabOf($order);

        return $this->renderPage($restaurant, $all, $tab, $this->in($all, $tab), $order, true);
    }

    /** Accepter (avec un temps de préparation), refuser, marquer prête, terminer. */
    #[Route('/{id}/statut', name: 'pro_order_status', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function status(Request $request, Order $order, #[CurrentUser] User $user): Response
    {
        if (!$this->isCsrfTokenValid('pro', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        $this->assertOwns($this->restaurantOf($user), $order);

        $to = OrderStatus::tryFrom($request->request->getString('to'));
        try {
            if ($to === null) {
                throw new \DomainException('Statut inconnu.');
            }
            $order->transitionTo($to, new \DateTimeImmutable(), $request->request->getInt('prep') ?: null);
            $this->em->flush();
            $this->addFlash('success', sprintf('Commande n°%d : %s', $order->getId(), mb_strtolower($to->label())));
        } catch (InvalidTransition|\DomainException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('pro_order_show', ['id' => $order->getId()]);
    }

    /** @param list<Order> $all @param list<Order> $list */
    private function renderPage(Restaurant $restaurant, array $all, string $tab, array $list, ?Order $selected, bool $detailOnMobile): Response
    {
        $counts = [];
        foreach (self::TABS as $key => $def) {
            $counts[$key] = $this->countIn($all, $key);
        }

        return $this->render('pro/orders.html.twig', [
            'restaurant' => $restaurant,
            'tabs' => self::TABS,
            'counts' => $counts,
            'tab' => $tab,
            'orders' => $list,
            'selected' => $selected,
            'detailOnMobile' => $detailOnMobile,
            'prepChoices' => [10, 15, 20, 30, 45, 60],
        ]);
    }

    /** @param list<Order> $all @return list<Order> */
    private function in(array $all, string $tab): array
    {
        $list = array_values(array_filter($all, fn (Order $o) => in_array($o->getStatus(), self::TABS[$tab]['statuses'], true)));
        // À traiter : les plus anciennes d'abord ; historique : les plus récentes d'abord.
        if ($tab !== 'done') {
            $list = array_reverse($list);
        }

        return $list;
    }

    /** @param list<Order> $all */
    private function countIn(array $all, string $tab): int
    {
        return count($this->in($all, $tab));
    }

    private function tabOf(Order $order): string
    {
        foreach (self::TABS as $key => $def) {
            if (in_array($order->getStatus(), $def['statuses'], true)) {
                return $key;
            }
        }

        return 'done';
    }

    private function restaurantOf(User $user): Restaurant
    {
        return $user->getRestaurant() ?? throw $this->createAccessDeniedException('Aucun restaurant rattaché à ce compte.');
    }

    private function assertOwns(Restaurant $restaurant, Order $order): void
    {
        if ($order->getRestaurant() !== $restaurant) { // R-18
            throw $this->createNotFoundException();
        }
    }
}
