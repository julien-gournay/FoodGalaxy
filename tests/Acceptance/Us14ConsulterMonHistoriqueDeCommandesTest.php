<?php

namespace App\Tests\Acceptance;

use App\Ordering\Domain\Order;
use App\Catalog\Domain\Product;
use App\Identity\Domain\User;

/** US-14 : Consulter mon historique de commandes (R-16, R-17) */
final class Us14ConsulterMonHistoriqueDeCommandesTest extends AcceptanceTestCase
{
    private Product $reine;
    private Order $commandeAda;

    protected function setUp(): void
    {
        parent::setUp();
        $resto = $this->makeRestaurant('Pizza', 'a@t.test');
        $this->reine = $this->makeProduct($resto, 'Reine', 1200);
        $autre = $this->makeProduct($resto, 'Plat secret de Bob', 1500);
        $ada = $this->makeUser('ada@t.test', User::ROLE_CUSTOMER, 'Ada');
        $bob = $this->makeUser('bob@t.test', User::ROLE_CUSTOMER, 'Bob');
        foreach ([[$ada, $this->reine], [$bob, $autre]] as [$client, $produit]) {
            $o = new Order($client, $resto, new \DateTimeImmutable('-1 day'));
            $o->addLine($produit, 1);
            $this->em->persist($o);
            if ($client === $ada) {
                $this->commandeAda = $o;
            }
        }
        $this->save();
        $this->logIn('ada@t.test');
    }

    public function test_un_client_voit_la_liste_de_ses_anciennes_commandes(): void
    {
        $this->client->request('GET', '/mes-commandes');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('body', 'Pizza');
        self::assertSelectorTextContains('body', '1 ligne(s)');
        self::assertCount(1, $this->client->getCrawler()->filter('a[href*="/mes-commandes/"]'));
    }

    public function test_un_client_ne_voit_pas_les_commandes_des_autres_clients(): void
    {
        $this->client->request('GET', '/mes-commandes');
        self::assertSelectorTextNotContains('body', 'Plat secret de Bob');

        $commandeBob = $this->orders()[1];
        $this->client->request('GET', '/mes-commandes/' . $commandeBob->getId());
        self::assertContains($this->client->getResponse()->getStatusCode(), [403, 404]);
    }

    public function test_une_ancienne_commande_affiche_les_prix_du_jour_de_la_commande_meme_si_la_carte_a_change(): void
    {
        $this->em->clear();
        $this->em->getRepository(Product::class)->find($this->reine->getId())->setPriceCents(9900)->setName('Reine renommée');
        $this->em->flush();

        $this->client->request('GET', '/mes-commandes/' . $this->commandeAda->getId());

        self::assertResponseIsSuccessful();
        $texte = $this->client->getCrawler()->filter('body')->text();
        self::assertMatchesRegularExpression('/12[,.]00/u', $texte);
        self::assertStringContainsString('Reine', $texte);
        self::assertDoesNotMatchRegularExpression('/99[,.]00/u', $texte);
    }
}
