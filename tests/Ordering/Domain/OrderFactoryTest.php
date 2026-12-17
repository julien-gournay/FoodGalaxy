<?php

namespace App\Tests\Ordering\Domain;

use App\Ordering\Domain\OrderFactory;
use App\Ordering\Domain\OrderRefused;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use PHPUnit\Framework\TestCase;

/** Règles R-05, R-12, R-13, R-14, R-15, R-16 (US-13). */
final class OrderFactoryTest extends TestCase
{
    private function restaurant(bool $open = true, int $minimum = 1500): Restaurant
    {
        return (new Restaurant())->setName('Chez Test')->setOpen($open)->setMinimumOrderCents($minimum);
    }

    private function product(Restaurant $r, int $price, bool $available = true, string $name = 'Plat'): Product
    {
        return (new Product($r))->setName($name)->setPriceCents($price)->setAvailable($available);
    }

    public function testCreatesOrderWithLinesAndTotal(): void
    {
        $r = $this->restaurant();
        $p1 = $this->product($r, 1250, name: 'Pizza');
        $p2 = $this->product($r, 350, name: 'Soda');
        $now = new \DateTimeImmutable('2026-05-02 12:00');

        $order = (new OrderFactory())->create(new User(), $r, [
            ['product' => $p1, 'quantity' => 1],
            ['product' => $p2, 'quantity' => 2],
        ], $now);

        self::assertCount(2, $order->getLines());
        self::assertSame(1950, $order->getTotalCents());
        $line = $order->getLines()->first();
        self::assertSame('Pizza', $line->getProductName());
        self::assertSame(1250, $line->getUnitPriceCents());
        self::assertEquals($now, $line->getOrderedAt()); // R-15
    }

    public function testUnitPriceIsFrozenWhenProductPriceChangesLater(): void // R-16
    {
        $r = $this->restaurant(minimum: 0);
        $p = $this->product($r, 1000);
        $order = (new OrderFactory())->create(new User(), $r, [['product' => $p, 'quantity' => 2]]);

        $p->setPriceCents(1500);

        self::assertSame(2000, $order->getTotalCents());
        self::assertSame(1000, $order->getLines()->first()->getUnitPriceCents());
    }

    public function testRefusesEmptyCart(): void
    {
        $this->expectException(OrderRefused::class);
        (new OrderFactory())->create(new User(), $this->restaurant(), []);
    }

    public function testRefusesWhenRestaurantIsClosed(): void // R-05
    {
        $r = $this->restaurant(open: false);
        try {
            (new OrderFactory())->create(new User(), $r, [['product' => $this->product($r, 2000), 'quantity' => 1]]);
            self::fail('Une commande sur un restaurant fermé doit être refusée.');
        } catch (OrderRefused $e) {
            self::assertSame(OrderRefused::RESTAURANT_CLOSED, $e->reason);
        }
    }

    public function testRefusesUnavailableProduct(): void // R-12
    {
        $r = $this->restaurant(minimum: 0);
        try {
            (new OrderFactory())->create(new User(), $r, [['product' => $this->product($r, 900, false, 'Tartare'), 'quantity' => 1]]);
            self::fail();
        } catch (OrderRefused $e) {
            self::assertSame(OrderRefused::PRODUCT_UNAVAILABLE, $e->reason);
            self::assertStringContainsString('Tartare', $e->getMessage());
        }
    }

    public function testRefusesBelowMinimumAndTellsMissingAmount(): void // R-14
    {
        $r = $this->restaurant(minimum: 1500);
        try {
            (new OrderFactory())->create(new User(), $r, [['product' => $this->product($r, 1000), 'quantity' => 1]]);
            self::fail();
        } catch (OrderRefused $e) {
            self::assertSame(OrderRefused::MINIMUM_NOT_REACHED, $e->reason);
            self::assertStringContainsString('5,00', $e->getMessage());
        }
    }

    public function testAcceptsExactlyTheMinimum(): void // R-14 : « atteindre » = >=
    {
        $r = $this->restaurant(minimum: 1500);
        $order = (new OrderFactory())->create(new User(), $r, [['product' => $this->product($r, 1500), 'quantity' => 1]]);

        self::assertSame(1500, $order->getTotalCents());
    }

    public function testRefusesProductFromAnotherRestaurant(): void // R-13
    {
        $r1 = $this->restaurant();
        $r2 = $this->restaurant();
        $this->expectException(OrderRefused::class);
        (new OrderFactory())->create(new User(), $r1, [['product' => $this->product($r2, 2000), 'quantity' => 1]]);
    }
}
