<?php

namespace App\Tests\Functional;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;

final class BackOfficeTest extends DatabaseWebTestCase
{
    public function testAdminCreatesRestaurantWithOwner(): void // US-03 / R-02
    {
        $this->makeUser('admin@t.test', User::ROLE_ADMIN);
        $this->save();
        $this->logIn('admin@t.test');

        $this->client->request('GET', '/admin/restaurants/nouveau');
        $this->client->submitForm('Créer le restaurant', [
            'admin_restaurant[name]' => 'Chez Luigi', 'admin_restaurant[address]' => '1 rue Pâtes',
            'admin_restaurant[cuisineType]' => 'Italienne', 'admin_restaurant[minimumOrderCents]' => '15',
            'admin_restaurant[ownerLastName]' => 'Rossi', 'admin_restaurant[ownerFirstName]' => 'Luigi',
            'admin_restaurant[ownerEmail]' => 'luigi@t.test', 'admin_restaurant[ownerPassword]' => 'secret123',
        ]);
        self::assertResponseRedirects('/admin');

        $r = $this->em->getRepository(Restaurant::class)->findOneBy(['name' => 'Chez Luigi']);
        self::assertSame(1500, $r->getMinimumOrderCents());
        self::assertTrue($r->getOwner()->isRestaurateur());
        self::assertFalse($r->isOpen());
    }

    public function testCustomerCannotAccessAdminNorPro(): void
    {
        $this->makeUser('c@t.test', User::ROLE_CUSTOMER);
        $this->save();
        $this->logIn('c@t.test');

        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/pro');
        self::assertResponseStatusCodeSame(403);
    }

    public function testRestaurateurTogglesOpeningAndMinimum(): void // US-04 / US-05
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', false, 1000);
        $this->save();
        $this->logIn('resto@t.test');

        $this->client->request('GET', '/pro');
        $this->client->submitForm('Ouvrir le restaurant');
        $this->client->request('GET', '/pro/reglages');
        $this->client->submitForm('Enregistrer', ['minimum_order[minimumOrderCents]' => '20']);

        $this->em->clear();
        $r = $this->em->getRepository(Restaurant::class)->find($r->getId());
        self::assertTrue($r->isOpen());
        self::assertSame(2000, $r->getMinimumOrderCents());
    }

    public function testRestaurateurManagesProductsOfOwnRestaurantOnly(): void // US-06/07/08, R-01
    {
        $mine = $this->makeRestaurant('Mine', 'resto@t.test');
        $other = $this->makeRestaurant('Autre', 'other@t.test');
        $theirs = $this->makeProduct($other, 'Plat voisin', 1000);
        $this->save();
        $this->logIn('resto@t.test');

        $this->client->request('GET', '/pro/produits/nouveau');
        $this->client->submitForm('Enregistrer', [
            'product[name]' => 'Lasagnes', 'product[description]' => 'Maison', 'product[category]' => 'Plats',
            'product[priceCents]' => '12.50', 'product[available]' => '1',
        ]);
        self::assertResponseRedirects('/pro/produits');

        $p = $this->em->getRepository(Product::class)->findOneBy(['name' => 'Lasagnes']);
        self::assertSame(1250, $p->getPriceCents());
        self::assertSame($mine->getId(), $p->getRestaurant()->getId());

        // masquer en rupture
        $this->client->request('GET', '/pro/produits');
        $this->client->submitForm('Masquer (rupture)');
        $this->em->clear();
        self::assertFalse($this->em->getRepository(Product::class)->find($p->getId())->isAvailable());

        // pas le droit de toucher au produit d'un autre restaurant
        $this->client->request('GET', '/pro/produits/' . $theirs->getId() . '/modifier');
        self::assertResponseStatusCodeSame(403);
    }
}
