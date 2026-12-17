<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\Product;
use App\Identity\Domain\User;

/** US-08 : Masquer un produit en rupture (R-12) */
final class Us08MasquerUnProduitEnRuptureTest extends AcceptanceTestCase
{
    private Product $produit;

    protected function setUp(): void
    {
        parent::setUp();
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', true, 0);
        $this->produit = $this->makeProduct($r, 'Diavola', 1250);
        $this->makeUser('client@t.test', User::ROLE_CUSTOMER);
        $this->save();
    }

    private function disponible(): bool
    {
        $this->em->clear();

        return $this->em->getRepository(Product::class)->find($this->produit->getId())->isAvailable();
    }

    private function basculer(string $bouton): void
    {
        $this->logIn('resto@t.test');
        $this->client->request('GET', '/pro/produits');
        $this->client->submitForm($bouton);
    }

    public function test_un_restaurateur_peut_masquer_un_produit_en_rupture(): void
    {
        $this->basculer('Masquer (rupture)');

        self::assertFalse($this->disponible());
    }

    public function test_un_produit_masque_napparait_pas_sur_la_carte_du_client(): void
    {
        $this->basculer('Masquer (rupture)');

        $this->client->request('GET', '/restaurants/' . $this->produit->getRestaurant()->getId());
        self::assertSelectorTextNotContains('body', 'Diavola');
    }

    public function test_un_client_ne_peut_pas_commander_un_produit_masque(): void
    {
        // Le client a déjà le produit dans son panier quand il tombe en rupture.
        $this->logIn('client@t.test');
        $this->addToCart($this->produit);
        $token = $this->cartToken($this->produit->getRestaurant());
        $this->basculer('Masquer (rupture)');
        $this->logIn('client@t.test');

        // 1) impossible d'ajouter un produit masqué au panier
        $this->client->request('POST', '/panier/ajouter/' . $this->produit->getId(), ['_token' => $token]);
        self::assertResponseStatusCodeSame(404);

        // 2) impossible de valider une commande qui le contient
        $this->client->request('POST', '/commande/valider', ['_token' => $token]);
        self::assertCount(0, $this->orders());
    }

    public function test_un_restaurateur_peut_reafficher_un_produit_precedemment_masque(): void
    {
        $this->basculer('Masquer (rupture)');
        $this->basculer('Réafficher');

        self::assertTrue($this->disponible());
        $this->client->request('GET', '/restaurants/' . $this->produit->getRestaurant()->getId());
        self::assertSelectorTextContains('body', 'Diavola');
    }
}
