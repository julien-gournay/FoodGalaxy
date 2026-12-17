<?php

namespace App\Tests\Acceptance;

use App\Ordering\Domain\Order;
use App\Identity\Domain\User;

/** US-09 : Consulter les commandes de mon restaurant (R-18) */
final class Us09ConsulterLesCommandesDeMonRestaurantTest extends AcceptanceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $mien = $this->makeRestaurant('Mien', 'resto@t.test');
        $autre = $this->makeRestaurant('Autre', 'autre@t.test');
        $ada = $this->makeUser('ada@t.test', User::ROLE_CUSTOMER, 'Ada');
        $bob = $this->makeUser('bob@t.test', User::ROLE_CUSTOMER, 'Bob');
        foreach ([[$ada, $mien, 'Plat de Ada'], [$bob, $autre, 'Plat de Bob']] as [$client, $resto, $plat]) {
            $o = new Order($client, $resto, new \DateTimeImmutable('-5 minutes'));
            $o->addLine($this->makeProduct($resto, $plat, 1500), 1);
            $this->em->persist($o);
        }
        $this->save();
        $this->logIn('resto@t.test');
    }

    public function test_un_restaurateur_voit_les_commandes_passees_dans_son_restaurant(): void
    {
        $this->client->request('GET', '/pro/commandes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.split__list', 'Ada');
        self::assertSelectorTextContains('.split__detail', 'Plat de Ada');
    }

    public function test_un_restaurateur_ne_voit_pas_les_commandes_des_autres_restaurants(): void
    {
        $this->client->request('GET', '/pro/commandes');
        self::assertSelectorTextNotContains('body', 'Bob');
        self::assertSelectorTextNotContains('body', 'Plat de Bob');

        $commandeBob = $this->orders()[1];
        $this->client->request('GET', '/pro/commandes/' . $commandeBob->getId());
        self::assertResponseStatusCodeSame(404);
    }
}
