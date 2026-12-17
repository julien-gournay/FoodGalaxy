<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;

/** US-03 : Créer un restaurant (admin) — R-01, R-02 */
final class Us03CreerUnRestaurantAdminTest extends AcceptanceTestCase
{
    private function creerAvecAdmin(string $nom, string $email): void
    {
        $this->client->request('GET', '/admin/restaurants/nouveau');
        $this->client->submitForm('Créer le restaurant', [
            'admin_restaurant[name]' => $nom, 'admin_restaurant[address]' => '1 rue Pâtes',
            'admin_restaurant[cuisineType]' => 'Italienne', 'admin_restaurant[minimumOrderCents]' => '15',
            'admin_restaurant[ownerLastName]' => 'Rossi', 'admin_restaurant[ownerFirstName]' => 'Luigi',
            'admin_restaurant[ownerEmail]' => $email, 'admin_restaurant[ownerPassword]' => 'secret123',
        ]);
    }

    private function connecterAdmin(): void
    {
        $this->makeUser('admin@t.test', User::ROLE_ADMIN);
        $this->save();
        $this->logIn('admin@t.test');
    }

    public function test_un_administrateur_peut_creer_un_restaurant_avec_nom_adresse_type_de_cuisine_et_minimum_de_commande(): void
    {
        $this->connecterAdmin();
        $this->creerAvecAdmin('Chez Luigi', 'luigi@t.test');

        self::assertResponseRedirects('/admin');
        $this->em->clear();
        $r = $this->em->getRepository(Restaurant::class)->findOneBy(['name' => 'Chez Luigi']);
        self::assertSame(['1 rue Pâtes', 'Italienne', 1500], [$r->getAddress(), $r->getCuisineType(), $r->getMinimumOrderCents()]);
    }

    public function test_un_administrateur_peut_rattacher_un_restaurateur_a_un_restaurant(): void
    {
        $this->connecterAdmin();
        $this->creerAvecAdmin('Chez Luigi', 'luigi@t.test');

        $this->em->clear();
        $owner = $this->em->getRepository(User::class)->findOneBy(['email' => 'luigi@t.test']);
        self::assertTrue($owner->isRestaurateur());
        self::assertSame('Chez Luigi', $owner->getRestaurant()->getName());

        $this->logIn('luigi@t.test');
        $this->client->request('GET', '/pro');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Chez Luigi');
    }

    public function test_un_restaurateur_ne_peut_pas_etre_rattache_a_deux_restaurants(): void
    {
        $premier = $this->makeRestaurant('Premier', 'luigi@t.test');
        $this->save();
        $owner = $this->em->getRepository(User::class)->findOneBy(['email' => 'luigi@t.test']);

        $second = (new Restaurant())->setName('Second')->setAddress('Lyon')->setCuisineType('Pizza')->setOwner($owner);
        $this->em->persist($second);

        $this->expectException(UniqueConstraintViolationException::class); // R-01 : contrainte d'unicité en base
        $this->em->flush();
    }

    public function test_un_restaurateur_ne_peut_pas_creer_un_restaurant(): void
    {
        $this->makeRestaurant('Resto', 'resto@t.test');
        $this->save();
        $this->logIn('resto@t.test');

        $this->client->request('GET', '/admin/restaurants/nouveau');
        self::assertResponseStatusCodeSame(403); // R-02 : seul l'admin crée les restaurants
        $this->client->request('GET', '/admin');
        self::assertResponseStatusCodeSame(403);
    }
}
