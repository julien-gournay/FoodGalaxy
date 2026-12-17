<?php

namespace App\Tests\Functional;

use App\Catalog\Domain\Restaurant;

final class OpeningHoursPagesTest extends DatabaseWebTestCase
{
    public function testRestaurateurSavesHoursAndInvalidOnesAreRejected(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test');
        $this->save();
        $id = $r->getId();
        $this->logIn('resto@t.test');

        // fermeture avant ouverture → refus
        $this->client->request('GET', '/pro/horaires');
        $this->client->submitForm('Enregistrer les horaires', [
            'hours[1][0][opens]' => '14:00', 'hours[1][0][closes]' => '12:00',
        ]);
        self::assertSelectorTextContains('body', 'la fermeture doit être après l');

        // créneaux valides (lundi midi + soir)
        $this->client->submitForm('Enregistrer les horaires', [
            'hours[1][0][opens]' => '11:30', 'hours[1][0][closes]' => '14:30',
            'hours[1][1][opens]' => '18:30', 'hours[1][1][closes]' => '22:30',
        ]);
        self::assertResponseRedirects('/pro/horaires');

        $this->em->clear();
        $r = $this->em->getRepository(Restaurant::class)->find($id);
        self::assertCount(2, $r->getSlots());
        self::assertTrue($r->isOpenAt(new \DateTimeImmutable('2026-12-14 12:00')));
        self::assertFalse($r->isOpenAt(new \DateTimeImmutable('2026-12-15 12:00'))); // mardi : fermé
    }

    public function testRestaurantOutsideHoursIsHiddenFromCustomers(): void
    {
        $r = $this->makeRestaurant('Trattoria Zéphyr', 'resto@t.test');
        $now = new \DateTimeImmutable();
        $other = (int) $now->modify('+1 day')->format('N'); // un créneau seulement demain
        $r->setSchedule([['day' => $other, 'opens' => '00:00', 'closes' => '23:59']]);
        $this->save();

        $this->client->request('GET', '/');
        self::assertSelectorTextNotContains('body', 'Zéphyr');
        $this->client->request('GET', '/restaurants/' . $r->getId());
        self::assertResponseStatusCodeSame(404);
    }
}
