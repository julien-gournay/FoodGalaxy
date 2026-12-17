<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\Restaurant;

/** US-05 : Définir le minimum de commande (R-07) */
final class Us05DefinirLeMinimumDeCommandeTest extends AcceptanceTestCase
{
    private function minimum(int $id): int
    {
        $this->em->clear();

        return $this->em->getRepository(Restaurant::class)->find($id)->getMinimumOrderCents();
    }

    public function test_un_restaurateur_peut_modifier_le_minimum_de_commande_de_son_restaurant(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', true, 1000);
        $autre = $this->makeRestaurant('Autre', 'b@t.test', true, 1000);
        $this->save();
        $this->logIn('resto@t.test');

        $this->client->request('GET', '/pro/reglages');
        $this->client->submitForm('Enregistrer', ['minimum_order[minimumOrderCents]' => '17.50']);

        self::assertSame(1750, $this->minimum($r->getId()));
        self::assertSame(1000, $this->minimum($autre->getId()));
    }

    public function test_le_minimum_de_commande_ne_peut_pas_etre_negatif(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', true, 1000);
        $this->save();
        $this->logIn('resto@t.test');

        $this->submitForcing('/pro/reglages', 'Enregistrer', ['minimum_order' => ['minimumOrderCents' => '-5']]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'ne peut pas être négatif');
        self::assertSame(1000, $this->minimum($r->getId()));
    }
}
