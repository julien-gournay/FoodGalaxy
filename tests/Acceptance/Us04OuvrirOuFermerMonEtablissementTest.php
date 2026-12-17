<?php

namespace App\Tests\Acceptance;

use App\Catalog\Domain\Restaurant;

/** US-04 : Ouvrir ou fermer mon établissement (R-04, R-05) */
final class Us04OuvrirOuFermerMonEtablissementTest extends AcceptanceTestCase
{
    private function ouvert(int $id): bool
    {
        $this->em->clear();

        return $this->em->getRepository(Restaurant::class)->find($id)->isOpen();
    }

    public function test_un_restaurateur_peut_ouvrir_son_restaurant(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', open: false);
        $this->save();
        $this->logIn('resto@t.test');

        $this->client->request('GET', '/pro');
        $this->client->submitForm('Ouvrir le restaurant');

        self::assertTrue($this->ouvert($r->getId()));
    }

    public function test_un_restaurateur_peut_fermer_son_restaurant(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', open: true);
        $this->save();
        $this->logIn('resto@t.test');

        $this->client->request('GET', '/pro');
        $this->client->submitForm('Fermer le restaurant');

        self::assertFalse($this->ouvert($r->getId()));
    }

    public function test_un_restaurateur_ne_peut_pas_ouvrir_ou_fermer_le_restaurant_dun_autre(): void
    {
        $mien = $this->makeRestaurant('Mien', 'a@t.test', open: true);
        $autre = $this->makeRestaurant('Autre', 'b@t.test', open: true);
        $this->makeUser('client@t.test', 'ROLE_CUSTOMER');
        $this->save();

        // Le restaurateur A ferme : seul SON restaurant change, même s'il tente de cibler celui de B.
        $this->logIn('a@t.test');
        $this->client->request('GET', '/pro');
        $token = $this->client->getCrawler()->filter('input[name=_token]')->first()->attr('value');
        $this->client->request('POST', '/pro/ouverture', ['_token' => $token, 'restaurant' => $autre->getId(), 'id' => $autre->getId()]);

        self::assertFalse($this->ouvert($mien->getId()));
        self::assertTrue($this->ouvert($autre->getId()), "Le restaurant d'un autre ne doit pas être touché.");

        // Un client n'a de toute façon pas accès à cette action.
        $this->logIn('client@t.test');
        $this->client->request('POST', '/pro/ouverture', ['_token' => $token]);
        self::assertResponseStatusCodeSame(403);
    }

    public function test_un_client_ne_peut_pas_commander_dans_un_restaurant_ferme(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', open: false, minimum: 0);
        $p = $this->makeProduct($r, 'Reine', 1200);
        $this->makeUser('client@t.test', 'ROLE_CUSTOMER');
        $this->save();
        $this->logIn('client@t.test');

        // Ni visible, ni ajoutable au panier, ni commandable.
        $this->client->request('GET', '/restaurants/' . $r->getId());
        self::assertResponseStatusCodeSame(404);
        $this->client->request('POST', '/panier/ajouter/' . $p->getId(), ['_token' => 'x']);
        self::assertContains($this->client->getResponse()->getStatusCode(), [403, 404]);
        self::assertCount(0, $this->orders());
    }
}
