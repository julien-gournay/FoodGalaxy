<?php

namespace App\Ordering\Application;

use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderStatus;

/**
 * Indicateurs du tableau de bord restaurateur. Travaille sur une liste de commandes déjà chargées
 * (pas de requête) : facile à tester.
 *
 * Chiffre d'affaires = commandes acceptées par le restaurant (en préparation, prêtes ou terminées),
 * au prix figé de chaque ligne (R-16). Les commandes refusées ou pas encore confirmées n'y comptent pas.
 */
final class RestaurantStats
{
    private const DAYS = ['', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.', 'dim.'];

    /**
     * @param iterable<Order> $orders
     *
     * @return array{
     *   pending: int, active: int,
     *   todayCount: int, todayRevenue: int,
     *   weekCount: int, weekRevenue: int, averageBasket: int,
     *   days: list<array{label: string, date: string, revenue: int, count: int, percent: int, today: bool}>,
     *   topProducts: list<array{name: string, quantity: int, revenue: int}>,
     * }
     */
    public function compute(iterable $orders, \DateTimeImmutable $now): array
    {
        $today = $now->setTime(0, 0);
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $d = $today->modify("-$i days");
            $days[$d->format('Y-m-d')] = [
                'label' => self::DAYS[(int) $d->format('N')],
                'date' => $d->format('d/m'),
                'revenue' => 0, 'count' => 0, 'percent' => 0, 'today' => $i === 0,
            ];
        }
        $weekStart = $today->modify('-6 days');

        $pending = $active = $todayCount = $todayRevenue = $weekCount = $weekRevenue = 0;
        $products = [];

        foreach ($orders as $order) {
            $status = $order->getStatus();
            if ($status === OrderStatus::Pending) {
                $pending++;
            }
            if ($status->isActive()) {
                $active++;
            }
            if (!$status->countsAsRevenue()) {
                continue;
            }

            $created = $order->getCreatedAt();
            if ($created < $weekStart) {
                continue;
            }
            $total = $order->getTotalCents();
            $key = $created->format('Y-m-d');
            if (isset($days[$key])) {
                $days[$key]['revenue'] += $total;
                $days[$key]['count']++;
            }
            $weekCount++;
            $weekRevenue += $total;
            if ($created >= $today) {
                $todayCount++;
                $todayRevenue += $total;
            }

            foreach ($order->getLines() as $line) {
                $name = $line->getProductName();
                $products[$name]['quantity'] = ($products[$name]['quantity'] ?? 0) + $line->getQuantity();
                $products[$name]['revenue'] = ($products[$name]['revenue'] ?? 0) + $line->getSubtotalCents();
            }
        }

        $max = max(1, ...array_column($days, 'revenue'));
        foreach ($days as &$day) {
            $day['percent'] = $day['revenue'] > 0 ? max(4, (int) round($day['revenue'] * 100 / $max)) : 0;
        }
        unset($day);

        uasort($products, fn (array $a, array $b) => [$b['quantity'], $b['revenue']] <=> [$a['quantity'], $a['revenue']]);
        $top = [];
        foreach (array_slice($products, 0, 5, true) as $name => $p) {
            $top[] = ['name' => $name, 'quantity' => $p['quantity'], 'revenue' => $p['revenue']];
        }

        return [
            'pending' => $pending,
            'active' => $active,
            'todayCount' => $todayCount,
            'todayRevenue' => $todayRevenue,
            'weekCount' => $weekCount,
            'weekRevenue' => $weekRevenue,
            'averageBasket' => $weekCount ? intdiv($weekRevenue, $weekCount) : 0,
            'days' => array_values($days),
            'topProducts' => $top,
        ];
    }
}
