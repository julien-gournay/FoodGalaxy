<?php

namespace App\Tests\Catalog\Domain;

use App\Ordering\Domain\OrderFactory;
use App\Ordering\Domain\OrderRefused;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use PHPUnit\Framework\TestCase;

/** R-04 / R-05 : l'interrupteur ET les horaires décident si on peut commander. */
final class OpeningHoursTest extends TestCase
{
    private function restaurant(bool $open = true): Restaurant
    {
        $r = (new Restaurant())->setName('Chez Test')->setOpen($open);
        // lundi → vendredi : 11:30-14:30 et 18:30-22:30
        $slots = [];
        foreach (range(1, 5) as $day) {
            $slots[] = ['day' => $day, 'opens' => '11:30', 'closes' => '14:30'];
            $slots[] = ['day' => $day, 'opens' => '18:30', 'closes' => '22:30'];
        }
        $r->setSchedule($slots);

        return $r;
    }

    public function testOpenInsideASlot(): void
    {
        $monday = new \DateTimeImmutable('2026-12-14 12:00'); // lundi
        self::assertTrue($this->restaurant()->isOpenAt($monday));
        self::assertSame('14:30', $this->restaurant()->currentSlot($monday)->getClosesAt());
    }

    public function testClosedBetweenSlotsAndOnClosedDays(): void
    {
        $r = $this->restaurant();
        self::assertFalse($r->isOpenAt(new \DateTimeImmutable('2026-12-14 16:00'))); // lundi après-midi
        self::assertFalse($r->isOpenAt(new \DateTimeImmutable('2026-12-19 12:00'))); // samedi : pas de créneau
    }

    public function testClosingTimeIsExclusiveAndOpeningInclusive(): void
    {
        $r = $this->restaurant();
        self::assertTrue($r->isOpenAt(new \DateTimeImmutable('2026-12-14 11:30')));
        self::assertFalse($r->isOpenAt(new \DateTimeImmutable('2026-12-14 14:30')));
    }

    public function testManualSwitchOffOverridesHours(): void
    {
        self::assertFalse($this->restaurant(open: false)->isOpenAt(new \DateTimeImmutable('2026-12-14 12:00')));
    }

    public function testNoScheduleMeansOnlyTheSwitchMatters(): void
    {
        $r = (new Restaurant())->setOpen(true);
        self::assertTrue($r->isOpenAt(new \DateTimeImmutable('2026-12-19 03:00')));
    }

    public function testOrderIsRefusedOutsideHours(): void
    {
        $r = $this->restaurant()->setMinimumOrderCents(0);
        $p = (new Product($r))->setName('Plat')->setPriceCents(1000);

        try {
            (new OrderFactory())->create(new User(), $r, [['product' => $p, 'quantity' => 1]], new \DateTimeImmutable('2026-12-14 16:00'));
            self::fail('Commande acceptée hors horaires.');
        } catch (OrderRefused $e) {
            self::assertSame(OrderRefused::RESTAURANT_CLOSED, $e->reason);
        }
    }
}
