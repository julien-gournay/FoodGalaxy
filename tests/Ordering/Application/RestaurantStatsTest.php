<?php

namespace App\Tests\Ordering\Application;

use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderStatus;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use App\Ordering\Application\RestaurantStats;
use PHPUnit\Framework\TestCase;

final class RestaurantStatsTest extends TestCase
{
    private Restaurant $r;
    private Product $pizza;
    private Product $soda;

    protected function setUp(): void
    {
        $this->r = (new Restaurant())->setName('R');
        $this->pizza = (new Product($this->r))->setName('Pizza')->setPriceCents(1000);
        $this->soda = (new Product($this->r))->setName('Soda')->setPriceCents(300);
    }

    private function order(string $at, OrderStatus $status, array $lines): Order
    {
        $o = new Order(new User(), $this->r, new \DateTimeImmutable($at));
        foreach ($lines as [$p, $q]) {
            $o->addLine($p, $q);
        }
        $t = new \DateTimeImmutable($at);
        foreach (match ($status) {
            OrderStatus::Pending => [],
            OrderStatus::Rejected => [OrderStatus::Rejected],
            OrderStatus::Preparing => [OrderStatus::Preparing],
            OrderStatus::Ready => [OrderStatus::Preparing, OrderStatus::Ready],
            OrderStatus::Completed => [OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Completed],
        } as $step) {
            $o->transitionTo($step, $t = $t->modify('+5 minutes'), $step === OrderStatus::Preparing ? 20 : null);
        }

        return $o;
    }

    public function testComputesTodayWeekAndBasket(): void
    {
        $now = new \DateTimeImmutable('2026-12-15 15:00');
        $stats = (new RestaurantStats())->compute([
            $this->order('2026-12-15 12:00', OrderStatus::Completed, [[$this->pizza, 2]]),             // 20,00 aujourd'hui
            $this->order('2026-12-15 13:00', OrderStatus::Preparing, [[$this->pizza, 1], [$this->soda, 1]]), // 13,00 aujourd'hui
            $this->order('2026-12-12 19:00', OrderStatus::Completed, [[$this->pizza, 1]]),             // 10,00
            $this->order('2026-12-15 14:00', OrderStatus::Pending, [[$this->pizza, 5]]),               // pas encore confirmée
            $this->order('2026-12-14 14:00', OrderStatus::Rejected, [[$this->pizza, 5]]),              // refusée
            $this->order('2026-11-01 14:00', OrderStatus::Completed, [[$this->pizza, 9]]),             // trop ancienne
        ], $now);

        self::assertSame(2, $stats['todayCount']);
        self::assertSame(3300, $stats['todayRevenue']);
        self::assertSame(3, $stats['weekCount']);
        self::assertSame(4300, $stats['weekRevenue']);
        self::assertSame(1433, $stats['averageBasket']);
        self::assertSame(1, $stats['pending']);
        self::assertSame(2, $stats['active']); // 1 en préparation + 1 nouvelle
    }

    public function testChartHasSevenDaysEndingToday(): void
    {
        $stats = (new RestaurantStats())->compute([
            $this->order('2026-12-15 12:00', OrderStatus::Completed, [[$this->pizza, 1]]),
        ], new \DateTimeImmutable('2026-12-15 15:00'));

        self::assertCount(7, $stats['days']);
        self::assertTrue($stats['days'][6]['today']);
        self::assertSame(100, $stats['days'][6]['percent']);
        self::assertSame(0, $stats['days'][0]['percent']);
    }

    public function testTopProductsAreRankedByQuantity(): void
    {
        $stats = (new RestaurantStats())->compute([
            $this->order('2026-12-15 12:00', OrderStatus::Completed, [[$this->pizza, 1], [$this->soda, 4]]),
            $this->order('2026-12-14 12:00', OrderStatus::Completed, [[$this->pizza, 1]]),
        ], new \DateTimeImmutable('2026-12-15 15:00'));

        self::assertSame('Soda', $stats['topProducts'][0]['name']);
        self::assertSame(4, $stats['topProducts'][0]['quantity']);
        self::assertSame(2, $stats['topProducts'][1]['quantity']);
    }

    public function testEmptyDataDoesNotDivideByZero(): void
    {
        $stats = (new RestaurantStats())->compute([], new \DateTimeImmutable('2026-12-15 15:00'));
        self::assertSame(0, $stats['averageBasket']);
        self::assertSame([], $stats['topProducts']);
    }
}
