<?php

namespace App\Tests\Functional;

use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderStatus;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;

/** Traitement des commandes par le restaurateur (US-09, R-18). */
final class ProOrdersTest extends DatabaseWebTestCase
{
    private function placeOrder(Restaurant $r, User $customer, string $note = ''): Order
    {
        $p = $this->makeProduct($r, 'Reine', 1200);
        $order = new Order($customer, $r, new \DateTimeImmutable('-3 minutes'));
        $order->addLine($p, 2);
        $order->setNote($note);
        $this->em->persist($order);

        return $order;
    }

    public function testRestaurateurAcceptsPreparesAndCompletesAnOrder(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test');
        $customer = $this->makeUser('c@t.test', User::ROLE_CUSTOMER, 'Ada');
        $order = $this->placeOrder($r, $customer, 'Sans oignons svp');
        $this->save();
        $id = $order->getId();
        $this->logIn('resto@t.test');

        // liste : la commande est dans « Nouvelles » avec le détail à droite
        $this->client->request('GET', '/pro/commandes');
        self::assertSelectorTextContains('.split__list', 'Ada');
        self::assertSelectorTextContains('.split__detail', 'Sans oignons svp');

        $this->client->request('GET', "/pro/commandes/$id");
        $this->client->submitForm('Accepter la commande', ['prep' => '30']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('.split__detail', 'En préparation');

        $this->client->submitForm('Marquer comme prête');
        $this->client->followRedirect();
        $this->client->submitForm('Commande remise · terminer');
        $this->client->followRedirect();

        $this->em->clear();
        $order = $this->em->getRepository(Order::class)->find($id);
        self::assertSame(OrderStatus::Completed, $order->getStatus());
        self::assertSame(30, $order->getPrepMinutes());
    }

    public function testRestaurateurCanRejectAndCustomerSeesIt(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test');
        $customer = $this->makeUser('c@t.test', User::ROLE_CUSTOMER);
        $order = $this->placeOrder($r, $customer);
        $this->save();
        $id = $order->getId();

        $this->logIn('resto@t.test');
        $this->client->request('GET', "/pro/commandes/$id");
        $this->client->submitForm('Refuser');

        $this->logIn('c@t.test');
        $this->client->request('GET', "/mes-commandes/$id");
        self::assertSelectorTextContains('body', 'Refusée par le restaurant');
    }

    public function testCustomerSeesAcceptedOrderEstimate(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test');
        $customer = $this->makeUser('c@t.test', User::ROLE_CUSTOMER);
        $order = $this->placeOrder($r, $customer);
        $order->transitionTo(OrderStatus::Preparing, new \DateTimeImmutable('2026-12-15 12:00'), 25);
        $this->save();

        $this->logIn('c@t.test');
        $this->client->request('GET', '/mes-commandes/' . $order->getId());
        self::assertSelectorTextContains('body', 'prête vers 12:25');
    }

    public function testRestaurateurCannotSeeOrActOnAnotherRestaurantsOrder(): void // R-18
    {
        $mine = $this->makeRestaurant('Mine', 'resto@t.test');
        $other = $this->makeRestaurant('Autre', 'other@t.test');
        $customer = $this->makeUser('c@t.test', User::ROLE_CUSTOMER);
        $theirs = $this->placeOrder($other, $customer);
        $this->save();
        $this->logIn('resto@t.test');

        $this->client->request('GET', '/pro/commandes/' . $theirs->getId());
        self::assertResponseStatusCodeSame(404);

        $this->client->request('GET', '/pro/commandes');
        self::assertSelectorTextNotContains('body', 'c@t.test');
    }

    public function testPendingCounterEndpoint(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test');
        $customer = $this->makeUser('c@t.test', User::ROLE_CUSTOMER);
        $this->placeOrder($r, $customer);
        $this->placeOrder($r, $customer);
        $this->save();
        $this->logIn('resto@t.test');

        $this->client->request('GET', '/pro/commandes/compteur');
        self::assertSame(2, json_decode($this->client->getResponse()->getContent(), true)['pending']);
    }

    public function testCustomerCannotUseProRoutes(): void
    {
        $this->makeUser('c@t.test', User::ROLE_CUSTOMER);
        $this->save();
        $this->logIn('c@t.test');

        $this->client->request('GET', '/pro/commandes');
        self::assertResponseStatusCodeSame(403);
        $this->client->request('GET', '/pro/horaires');
        self::assertResponseStatusCodeSame(403);
    }
}
