<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductCategory;

/** US-06 : Ajouter un produit à ma carte (R-08, R-09, R-10, R-11) */
final class Us06AjouterUnProduitAMaCarteTest extends AcceptanceTestCase
{
    private const FORM = '/pro/produits/nouveau';

    private function champs(array $remplace = []): array
    {
        return array_replace(['product[name]' => 'Lasagnes', 'product[description]' => 'Maison', 'product[category]' => 'Plats',
            'product[priceCents]' => '12.50', 'product[available]' => '1'], $remplace);
    }

    private function produits(): array
    {
        $this->em->clear();

        return $this->em->getRepository(Product::class)->findAll();
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->makeRestaurant('Mien', 'resto@t.test');
        $this->makeRestaurant('Autre', 'autre@t.test');
        $this->save();
        $this->logIn('resto@t.test');
    }

    public function test_un_restaurateur_peut_ajouter_un_produit_avec_nom_description_prix_et_rubrique(): void
    {
        $this->client->request('GET', self::FORM);
        $this->client->submitForm('Enregistrer', $this->champs());

        self::assertResponseRedirects('/pro/produits');
        [$p] = $this->produits();
        self::assertSame(['Lasagnes', 'Maison', 1250, ProductCategory::Main], [$p->getName(), $p->getDescription(), $p->getPriceCents(), $p->getCategory()]);
    }

    public function test_un_restaurateur_ne_peut_pas_ajouter_un_produit_sans_rubrique(): void
    {
        $this->submitForcing(self::FORM, 'Enregistrer', ['product' => ['category' => '']]);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('body', 'Choisis une rubrique');
        self::assertCount(0, $this->produits());
    }

    public function test_un_produit_ne_peut_etre_classe_que_dans_entrees_plats_desserts_ou_boissons(): void
    {
        self::assertSame(['Entrées', 'Plats', 'Desserts', 'Boissons'], array_map(fn ($c) => $c->value, ProductCategory::cases()));

        $this->submitForcing(self::FORM, 'Enregistrer', ['product' => ['category' => 'Apéritifs']]);
        self::assertResponseStatusCodeSame(422);
        self::assertCount(0, $this->produits());

        foreach (ProductCategory::cases() as $i => $categorie) {
            $this->client->request('GET', self::FORM);
            $this->client->submitForm('Enregistrer', $this->champs(['product[name]' => "Produit $i", 'product[category]' => $categorie->value]));
        }
        self::assertCount(4, $this->produits());
    }

    public function test_le_prix_dun_produit_est_exprime_en_euros_toutes_taxes_comprises_au_centime_pres(): void
    {
        foreach (['9.99' => 999, '12.5' => 1250, '0.05' => 5, '10' => 1000] as $saisie => $centimes) {
            $this->client->request('GET', self::FORM);
            $this->client->submitForm('Enregistrer', $this->champs(['product[name]' => "P $saisie", 'product[priceCents]' => $saisie]));
        }
        $prix = array_map(fn (Product $p) => $p->getPriceCents(), $this->produits());
        sort($prix);
        self::assertSame([5, 999, 1000, 1250], $prix, 'Prix stockés en centimes (pas d\'erreur d\'arrondi).');

        $this->submitForcing(self::FORM, 'Enregistrer', ['product' => ['priceCents' => '0']]);
        self::assertSelectorTextContains('body', 'supérieur à 0');
    }

    public function test_un_restaurateur_ne_peut_pas_ajouter_un_produit_a_la_carte_dun_autre_restaurant(): void
    {
        $autre = $this->makeRestaurant('Troisième', 'x@t.test');
        $this->save();

        // Forcer un identifiant de restaurant dans la requête est rejeté (champ inconnu), rien n'est créé.
        $this->submitForcing(self::FORM, 'Enregistrer', ['product' => ['name' => 'Intrus', 'description' => 'x', 'category' => 'Plats', 'priceCents' => '5', 'restaurant' => $autre->getId()]]);
        self::assertResponseStatusCodeSame(422);
        self::assertCount(0, $this->produits());

        // Un ajout normal atterrit toujours dans SON restaurant.
        $this->client->request('GET', self::FORM);
        $this->client->submitForm('Enregistrer', $this->champs());
        self::assertSame('Mien', $this->produits()[0]->getRestaurant()->getName());

        // Et il ne peut pas modifier le produit d'un autre.
        $this->em->clear();
        $autre2 = $this->em->getRepository(\App\Catalog\Domain\Restaurant::class)->findOneBy(['name' => 'Autre']);
        $produitAutre = $this->makeProduct($autre2, 'Plat voisin', 1000);
        $this->save();
        $this->client->request('GET', '/pro/produits/' . $produitAutre->getId() . '/modifier');
        self::assertResponseStatusCodeSame(403);
    }
}
