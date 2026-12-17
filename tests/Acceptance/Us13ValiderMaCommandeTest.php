<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;

/** US-13 : Valider ma commande (R-05, R-07, R-12, R-14, R-15, R-16) */
final class Us13ValiderMaCommandeTest extends AcceptanceTestCase
{
    private Restaurant $resto;
    private Product $reine;
    private Product $tiramisu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resto = $this->makeRestaurant('Pizza', 'a@t.test', true, 2000);
        $this->reine = $this->makeProduct($this->resto, 'Reine', 1200);
        $this->tiramisu = $this->makeProduct($this->resto, 'Tiramisu', 600);
        $this->makeUser('client@t.test', User::ROLE_CUSTOMER);
        $this->save();
        $this->logIn('client@t.test');
    }

    public function test_un_client_peut_valider_un_panier_qui_atteint_le_minimum_de_commande(): void
    {
        $this->addToCart($this->reine);
        $this->setQuantity($this->reine, 2);   // 24 € ≥ 20 €
        $this->validateCart($this->resto);

        self::assertCount(1, $this->orders());
        self::assertResponseRedirects('/mes-commandes/' . $this->orders()[0]->getId());
    }

    public function test_un_client_ne_peut_pas_valider_un_panier_inferieur_au_minimum_de_commande(): void
    {
        $this->addToCart($this->tiramisu);   // 6 € < 20 €
        $this->validateCart($this->resto);

        self::assertCount(0, $this->orders());
        self::assertResponseRedirects('/panier');
    }

    public function test_le_client_est_informe_du_montant_manquant_pour_atteindre_le_minimum(): void
    {
        $this->addToCart($this->tiramisu);

        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('body', 'Minimum de commande');
        self::assertSelectorTextContains('body', 'Il te manque');
        self::assertMatchesRegularExpression('/Il te manque\s*14[,.]00/u', $this->client->getCrawler()->filter('body')->text());
    }

    public function test_un_client_ne_peut_pas_valider_une_commande_si_le_restaurant_vient_de_fermer(): void
    {
        $this->addToCart($this->reine);
        $this->setQuantity($this->reine, 2);
        $token = $this->cartToken($this->resto);

        $this->em->clear();
        $this->em->getRepository(Restaurant::class)->find($this->resto->getId())->setOpen(false);
        $this->em->flush();

        $this->client->request('POST', '/commande/valider', ['_token' => $token]);
        self::assertCount(0, $this->orders());
    }

    public function test_un_client_ne_peut_pas_valider_une_commande_si_un_produit_est_devenu_indisponible(): void
    {
        $this->addToCart($this->reine);
        $this->setQuantity($this->reine, 2);
        $token = $this->cartToken($this->resto);

        $this->em->clear();
        $this->em->getRepository(Product::class)->find($this->reine->getId())->setAvailable(false);
        $this->em->flush();

        $this->client->request('POST', '/commande/valider', ['_token' => $token]);
        self::assertCount(0, $this->orders());
        self::assertResponseRedirects('/panier');
    }

    public function test_chaque_ligne_de_commande_enregistre_la_date_le_produit_la_quantite_et_le_prix_unitaire_du_jour(): void
    {
        $this->addToCart($this->reine);
        $this->setQuantity($this->reine, 2);
        $this->addToCart($this->tiramisu);
        $this->validateCart($this->resto);

        $lignes = $this->orders()[0]->getLines();
        self::assertCount(2, $lignes);
        $reine = $lignes->filter(fn ($l) => 'Reine' === $l->getProductName())->first();
        self::assertSame(2, $reine->getQuantity());
        self::assertSame(1200, $reine->getUnitPriceCents());
        self::assertEqualsWithDelta(time(), $reine->getOrderedAt()->getTimestamp(), 60);
    }
}
