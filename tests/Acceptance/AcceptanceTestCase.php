<?php

namespace App\Tests\Acceptance;

use App\Ordering\Domain\Order;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\Restaurant;
use App\Tests\Functional\DatabaseWebTestCase;

/**
 * Socle des tests d'acceptation : un fichier par user story (US-01 … US-14),
 * un test par critère du board « TEST ». On passe par les vraies pages (HTTP), comme un utilisateur.
 */
abstract class AcceptanceTestCase extends DatabaseWebTestCase
{
    protected function addToCart(Product $product): void
    {
        $crawler = $this->client->request('GET', '/restaurants/' . $product->getRestaurant()->getId());
        $form = $crawler->filter(sprintf("form[action$='/panier/ajouter/%d']", $product->getId()))->form();
        $this->client->submit($form);
    }

    /** Jeton CSRF « cart », lu sur la page d'un restaurant. */
    protected function cartToken(Restaurant $restaurant): string
    {
        $crawler = $this->client->request('GET', '/restaurants/' . $restaurant->getId());

        return $crawler->filter('input[name=_token]')->first()->attr('value');
    }

    protected function setQuantity(Product $product, int $quantity): void
    {
        $this->client->request('POST', '/panier/quantite/' . $product->getId(), [
            '_token' => $this->cartToken($product->getRestaurant()), 'quantity' => $quantity,
        ]);
    }

    protected function validateCart(Restaurant $restaurant, string $note = ''): void
    {
        $this->client->request('POST', '/commande/valider', ['_token' => $this->cartToken($restaurant), 'note' => $note]);
    }

    /** @return list<Order> */
    protected function orders(): array
    {
        $this->em->clear();

        return $this->em->getRepository(Order::class)->findBy([], ['id' => 'ASC']);
    }

    /** Soumet un formulaire en remplaçant des valeurs que le navigateur n'autoriserait pas (liste déroulante, etc.). */
    protected function submitForcing(string $uri, string $button, array $overrides): void
    {
        $crawler = $this->client->request('GET', $uri);
        $form = $crawler->selectButton($button)->form();
        $values = array_replace_recursive($form->getPhpValues(), $overrides);
        $this->client->request($form->getMethod(), $form->getUri(), $values);
    }
}
