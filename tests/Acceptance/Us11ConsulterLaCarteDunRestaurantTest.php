<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\ProductCategory;

/** US-11 : Consulter la carte d'un restaurant (R-10, R-12) */
final class Us11ConsulterLaCarteDunRestaurantTest extends AcceptanceTestCase
{
    private int $id;

    protected function setUp(): void
    {
        parent::setUp();
        $r = $this->makeRestaurant('Pizza', 'a@t.test');
        $this->makeProduct($r, 'Burrata', 900, true, ProductCategory::Starter);
        $this->makeProduct($r, 'Reine', 1200, true, ProductCategory::Main);
        $this->makeProduct($r, 'Tiramisu', 600, true, ProductCategory::Dessert);
        $this->makeProduct($r, 'Limonade', 350, true, ProductCategory::Drink);
        $this->makeProduct($r, 'Diavola en rupture', 1300, false, ProductCategory::Main);
        $this->save();
        $this->id = $r->getId();
    }

    public function test_un_client_voit_les_produits_dun_restaurant_classes_par_rubrique(): void
    {
        $crawler = $this->client->request('GET', '/restaurants/' . $this->id);

        self::assertResponseIsSuccessful();
        $rubriques = $crawler->filter('h2.rubrique')->each(fn ($n) => $n->text());
        foreach (['Entrées', 'Plats', 'Desserts', 'Boissons'] as $attendue) {
            self::assertNotEmpty(array_filter($rubriques, fn ($t) => str_contains($t, $attendue)), "Rubrique $attendue manquante");
        }
        foreach (['Burrata', 'Reine', 'Tiramisu', 'Limonade'] as $produit) {
            self::assertSelectorTextContains('body', $produit);
        }
    }

    public function test_un_client_ne_voit_pas_les_produits_en_rupture(): void
    {
        $this->client->request('GET', '/restaurants/' . $this->id);

        self::assertSelectorTextNotContains('body', 'Diavola');
    }
}
