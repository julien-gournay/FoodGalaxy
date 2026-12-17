<?php

namespace App\Tests\Functional;

use App\Ordering\Domain\Order;
use App\Identity\Domain\User;

final class OrderingFlowTest extends DatabaseWebTestCase
{
    public function testHomeListsOnlyOpenRestaurants(): void // R-06 / US-10
    {
        $this->makeRestaurant('Pizza Ouverte', 'a@t.test', true);
        $closed = $this->makeRestaurant('Resto Fermé', 'b@t.test', false);
        $this->save();

        $this->client->request('GET', '/');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Pizza Ouverte');
        self::assertSelectorTextNotContains('body', 'Resto Fermé');

        $this->client->request('GET', '/restaurants/' . $closed->getId());
        self::assertResponseStatusCodeSame(404);
    }

    public function testMenuHidesUnavailableProducts(): void // R-12 / US-11
    {
        $r = $this->makeRestaurant('Pizza', 'a@t.test');
        $this->makeProduct($r, 'Margherita', 900);
        $this->makeProduct($r, 'Pizza en rupture', 900, false);
        $this->save();

        $this->client->request('GET', '/restaurants/' . $r->getId());
        self::assertSelectorTextContains('body', 'Margherita');
        self::assertSelectorTextNotContains('body', 'Pizza en rupture');
    }

    public function testRegistrationCreatesACustomerAndRequiresAllFields(): void // US-01 / R-03
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'registration[lastName]' => 'Durand', 'registration[firstName]' => 'Zoé',
            'registration[email]' => 'zoe@t.test', 'registration[address]' => '',
            'registration[plainPassword]' => 'secret123',
        ]);
        self::assertSelectorTextContains('body', 'Ce champ est obligatoire');

        $this->client->submitForm('Créer mon compte', ['registration[address]' => '3 rue X, Lyon', 'registration[plainPassword]' => 'secret123']);
        self::assertResponseRedirects();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'zoe@t.test']);
        self::assertTrue($user->isCustomer());
    }

    public function testEmailMustBeUnique(): void // US-01
    {
        $this->makeUser('dup@t.test', User::ROLE_CUSTOMER);
        $this->save();

        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', [
            'registration[lastName]' => 'A', 'registration[firstName]' => 'B', 'registration[email]' => 'dup@t.test',
            'registration[address]' => 'X', 'registration[plainPassword]' => 'secret123',
        ]);
        self::assertSelectorTextContains('body', 'déjà utilisé');
    }

    public function testAnonymousCannotValidateAnOrder(): void // R-03
    {
        $this->client->request('POST', '/commande/valider');
        self::assertResponseRedirects('http://localhost/connexion');
    }

    public function testFullOrderFlowAndHistoryIsPrivate(): void // US-12 → US-14, R-16, R-17, R-18
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', true, 1500);
        $p = $this->makeProduct($r, 'Reine', 1200);
        $this->makeUser('c1@t.test', User::ROLE_CUSTOMER, 'Ada');
        $this->makeUser('c2@t.test', User::ROLE_CUSTOMER, 'Bob');
        $this->save();
        $this->logIn('c1@t.test');

        // un seul exemplaire (12 €) < minimum 15 € → refus avec le montant manquant
        $this->client->request('GET', '/restaurants/' . $r->getId());
        $this->client->submitForm('Ajouter');
        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('body', 'Il te manque 3,00');
        $this->client->request('POST', '/commande/valider', ['_token' => $this->csrf()]);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Le minimum de commande');
        self::assertCount(0, $this->em->getRepository(Order::class)->findAll());

        // deux exemplaires = 24 € → accepté
        $this->client->request('POST', '/panier/quantite/' . $p->getId(), ['_token' => $this->csrf(), 'quantity' => 2]);
        $this->client->request('POST', '/commande/valider', ['_token' => $this->csrf()]);
        self::assertResponseRedirects();
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', '24,00');

        // le prix change ensuite : la commande passée ne bouge pas (R-16)
        $p = $this->em->getRepository(\App\Catalog\Domain\Product::class)->find($p->getId());
        $p->setPriceCents(2000);
        $this->save();
        $this->client->request('GET', '/mes-commandes');
        self::assertSelectorTextContains('body', '24,00');
        $orderId = $this->em->getRepository(Order::class)->findAll()[0]->getId();

        // l'autre client ne voit pas cette commande (R-17)
        $this->logIn('c2@t.test');
        $this->client->request('GET', '/mes-commandes/' . $orderId);
        self::assertResponseStatusCodeSame(404);
        $this->client->request('GET', '/mes-commandes');
        self::assertSelectorTextNotContains('body', 'Pizza');

        // le restaurateur la voit (R-18)
        $this->logIn('resto@t.test');
        $this->client->request('GET', '/pro/commandes');
        self::assertSelectorTextContains('body', 'Ada');
    }

    public function testCartHoldsOneRestaurantOnly(): void // R-13
    {
        $r1 = $this->makeRestaurant('Resto Un', 'a@t.test');
        $r2 = $this->makeRestaurant('Resto Deux', 'b@t.test');
        $this->makeProduct($r1, 'Plat un', 1000);
        $p2 = $this->makeProduct($r2, 'Plat deux', 1000);
        $this->save();

        $this->client->request('GET', '/restaurants/' . $r1->getId());
        $this->client->submitForm('Ajouter');
        $this->client->request('GET', '/restaurants/' . $r2->getId());
        $this->client->submitForm('Ajouter');
        self::assertResponseRedirects('/panier/conflit/' . $p2->getId());
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'Un seul restaurant à la fois');

        // la page de confirmation peut être rechargée sans erreur (GET)
        $this->client->reload();
        self::assertResponseIsSuccessful();

        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('body', 'Plat un');
        self::assertSelectorTextNotContains('body', 'Plat deux');

        $this->client->request('GET', '/restaurants/' . $r2->getId());
        $this->client->submitForm('Ajouter');
        $this->client->followRedirect();
        $this->client->submitForm('Oui, vider le panier');
        $this->client->request('GET', '/panier');
        self::assertSelectorTextContains('body', 'Plat deux');
    }

    private function csrf(): string
    {
        $this->client->request('GET', '/restaurants/' . $this->em->getRepository(\App\Catalog\Domain\Restaurant::class)->findOneBy([])->getId());

        return $this->client->getCrawler()->filter('input[name=_token]')->first()->attr('value');
    }

    public function testConflictPageSurvivesStaleCartAndEmptyCart(): void // régression : page de conflit
    {
        $r1 = $this->makeRestaurant('Resto Un', 'a@t.test');
        $p = $this->makeProduct($r1, 'Plat un', 1000);
        $this->save();

        // panier vide : pas de conflit, on revient à la carte au lieu de planter
        $this->client->request('GET', '/panier/conflit/' . $p->getId());
        self::assertResponseRedirects('/restaurants/' . $r1->getId());

        // produit inconnu ou indisponible : 404
        $this->client->request('GET', '/panier/conflit/9999');
        self::assertResponseStatusCodeSame(404);
    }
}
