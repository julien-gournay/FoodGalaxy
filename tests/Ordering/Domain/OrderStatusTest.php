<?php

namespace App\Tests\Ordering\Domain;

use App\Ordering\Domain\InvalidTransition;
use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderStatus;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use PHPUnit\Framework\TestCase;

/** Cycle de vie d'une commande côté restaurant. */
final class OrderStatusTest extends TestCase
{
    private function order(): Order
    {
        return new Order(new User(), new Restaurant(), new \DateTimeImmutable('2026-05-02 12:00'));
    }

    public function testNewOrderIsPending(): void
    {
        self::assertSame(OrderStatus::Pending, $this->order()->getStatus());
    }

    public function testHappyPathPendingToCompleted(): void
    {
        $o = $this->order();
        $t = new \DateTimeImmutable('2026-05-02 12:05');

        $o->transitionTo(OrderStatus::Preparing, $t, 20);
        self::assertSame(20, $o->getPrepMinutes());
        self::assertEquals(new \DateTimeImmutable('2026-05-02 12:25'), $o->getEstimatedReadyAt());

        $o->transitionTo(OrderStatus::Ready, $t->modify('+15 minutes'));
        $o->transitionTo(OrderStatus::Completed, $t->modify('+20 minutes'));
        self::assertSame(OrderStatus::Completed, $o->getStatus());
    }

    public function testAcceptingRequiresAPrepTime(): void
    {
        foreach ([null, 0, 4, 121] as $minutes) {
            try {
                $this->order()->transitionTo(OrderStatus::Preparing, new \DateTimeImmutable(), $minutes);
                self::fail("Temps de préparation $minutes accepté à tort.");
            } catch (InvalidTransition) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testCannotSkipSteps(): void
    {
        $this->expectException(InvalidTransition::class);
        $this->order()->transitionTo(OrderStatus::Completed, new \DateTimeImmutable());
    }

    public function testFinalStatusesAreFinal(): void
    {
        $o = $this->order();
        $o->transitionTo(OrderStatus::Rejected, new \DateTimeImmutable());

        $this->expectException(InvalidTransition::class);
        $o->transitionTo(OrderStatus::Preparing, new \DateTimeImmutable(), 20);
    }

    public function testRevenueOnlyCountsAcceptedOrders(): void
    {
        self::assertFalse(OrderStatus::Pending->countsAsRevenue());
        self::assertFalse(OrderStatus::Rejected->countsAsRevenue());
        self::assertTrue(OrderStatus::Preparing->countsAsRevenue());
        self::assertTrue(OrderStatus::Completed->countsAsRevenue());
    }
}
