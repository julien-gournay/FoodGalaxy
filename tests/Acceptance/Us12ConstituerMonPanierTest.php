<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\Product;
use App\Identity\Domain\User;

/** US-12 : Constituer mon panier (R-13) */
final class Us12ConstituerMonPanierTest extends AcceptanceTestCase
{
    private Product $reine;
    private Product $margherita;
    private Product $sushi;

    protected function setUp(): void
    {
        parent::setUp();
        $pizza = $this->makeRestaurant('Pizza', 'a@t.test');
        $japon = $this->makeRestaurant('Sushi', 'b@t.test');
        $this->reine = $this->makeProduct($pizza, 'Reine', 1200);
        $this->margherita = $this->makeProduct($pizza, 'Margherita', 1000);
        $this->sushi = $this->makeProduct($japon, 'Maki saumon', 800);
        $this->makeUser('client@t.test', User::ROLE_CUSTOMER);
        $this->save();
        $this->logIn('client@t.test');
    }

    public function test_un_client_peut_ajouter_des_produits_dun_restaurant_a_son_panier(): void
    {
        $this->addToCart($this->reine);
        $this->addToCart($this->margherita);

        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('body', 'Reine');
        self::assertSelectorTextContains('body', 'Margherita');
    }

    public function test_un_client_peut_modifier_la_quantite_dun_produit_dans_son_panier(): void
    {
        $this->addToCart($this->reine);
        $this->setQuantity($this->reine, 3);

        $crawler = $this->client->request('GET', '/panier');
        self::assertSame('3', $crawler->filter('input[name=quantity]')->first()->attr('value'));
    }

    public function test_un_panier_ne_peut_contenir_que_des_produits_dun_seul_restaurant(): void
    {
        $this->addToCart($this->reine);
        $this->addToCart($this->sushi);   // conflit : redirigé, pas ajouté

        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('body', 'Reine');
        self::assertSelectorTextNotContains('body', 'Maki saumon');
    }

    public function test_un_client_est_prevenu_quand_il_ajoute_un_produit_dun_autre_restaurant(): void
    {
        $this->addToCart($this->reine);
        $this->addToCart($this->sushi);

        self::assertResponseRedirects('/panier/conflit/' . $this->sushi->getId());
        $this->client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Sushi');
        self::assertSelectorTextContains('body', 'Pizza');
    }

    public function test_un_client_peut_vider_son_panier_pour_commander_dans_un_autre_restaurant(): void
    {
        $this->addToCart($this->reine);
        $crawler = $this->client->request('GET', '/panier');
        $this->client->submit($crawler->selectButton('Vider')->form());
        $this->addToCart($this->sushi);

        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('body', 'Maki saumon');
        self::assertSelectorTextNotContains('body', 'Reine');
    }
}
