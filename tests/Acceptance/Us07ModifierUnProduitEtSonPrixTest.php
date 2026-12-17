<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\Product;
use App\Identity\Domain\User;

/** US-07 : Modifier un produit et son prix (R-10, R-16) */
final class Us07ModifierUnProduitEtSonPrixTest extends AcceptanceTestCase
{
    private Product $produit;

    protected function setUp(): void
    {
        parent::setUp();
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', true, 1000);
        $this->produit = $this->makeProduct($r, 'Reine', 1200);
        $this->makeUser('client@t.test', User::ROLE_CUSTOMER);
        $this->save();
    }

    private function changerPrix(string $euros): void
    {
        $this->logIn('resto@t.test');
        $this->client->request('GET', '/pro/produits/' . $this->produit->getId() . '/modifier');
        $this->client->submitForm('Enregistrer', ['product[priceCents]' => $euros]);
    }

    private function prixEnBase(): int
    {
        $this->em->clear();

        return $this->em->getRepository(Product::class)->find($this->produit->getId())->getPriceCents();
    }

    public function test_un_restaurateur_peut_modifier_le_prix_dun_produit(): void
    {
        $this->changerPrix('13.90');

        self::assertResponseRedirects('/pro/produits');
        self::assertSame(1390, $this->prixEnBase());
    }

    public function test_un_changement_de_prix_ne_modifie_pas_les_commandes_deja_passees(): void
    {
        $this->logIn('client@t.test');
        $this->addToCart($this->produit);
        $this->validateCart($this->produit->getRestaurant());
        self::assertSame(1200, $this->orders()[0]->getLines()->first()->getUnitPriceCents());

        $this->changerPrix('20.00');

        $commande = $this->orders()[0];
        self::assertSame(1200, $commande->getLines()->first()->getUnitPriceCents());
        self::assertSame(1200, $commande->getTotalCents());
    }

    public function test_un_changement_de_prix_sapplique_aux_nouvelles_commandes(): void
    {
        $this->changerPrix('20.00');

        $this->logIn('client@t.test');
        $this->addToCart($this->produit);
        $this->validateCart($this->produit->getRestaurant());

        self::assertSame(2000, $this->orders()[0]->getTotalCents());
    }
}
