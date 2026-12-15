<?php

namespace App\Tests\Acceptance;

/** US-10 : Consulter les restaurants ouverts (R-04, R-05, R-06) */
final class Us10ConsulterLesRestaurantsOuvertsTest extends AcceptanceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->makeRestaurant('Chez Ouvert', 'a@t.test', true, 1500);
        $this->makeRestaurant('Chez Ferme', 'b@t.test', false);
        $this->save();
    }

    public function test_un_client_voit_la_liste_des_restaurants_ouverts(): void
    {
        $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('#results', 'Chez Ouvert');
    }

    public function test_un_client_ne_voit_pas_les_restaurants_fermes(): void
    {
        $this->client->request('GET', '/');

        self::assertSelectorTextNotContains('#results', 'Chez Ferme');
        self::assertCount(1, $this->client->getCrawler()->filter('#results .rcard'));
    }

    public function test_chaque_restaurant_affiche_son_nom_son_type_de_cuisine_et_son_minimum_de_commande(): void
    {
        $this->client->request('GET', '/');

        $carte = $this->client->getCrawler()->filter('#results .rcard')->first()->text();
        self::assertStringContainsString('Chez Ouvert', $carte);
        self::assertStringContainsString('Pizza', $carte);
        self::assertMatchesRegularExpression('/Min\.\s*15[,.]00/u', $carte);
    }
}
