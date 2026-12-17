<?php

namespace App\Tests\Functional;

use App\Identity\Domain\User;

/** Régression : la connexion par le vrai formulaire (avec jeton CSRF) doit fonctionner sans JavaScript. */
final class LoginTest extends DatabaseWebTestCase
{
    public function testLoginFormWorksWithItsCsrfToken(): void // US-02
    {
        $this->makeUser('ada@t.test', User::ROLE_CUSTOMER, 'Ada');
        $this->save();

        $crawler = $this->client->request('GET', '/connexion');
        self::assertNotSame('csrf-token', $crawler->filter('input[name=_csrf_token]')->attr('value'), 'Jeton « stateless » : il faudrait du JavaScript.');

        $this->client->submitForm('Se connecter', ['_username' => 'ada@t.test', '_password' => 'secret123']);
        self::assertResponseRedirects('/');
        $this->client->request('GET', '/mes-commandes');
        self::assertResponseIsSuccessful();
    }

    public function testWrongPasswordIsRejected(): void
    {
        $this->makeUser('ada@t.test', User::ROLE_CUSTOMER);
        $this->save();

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'ada@t.test', '_password' => 'mauvais']);
        $this->client->followRedirect();
        self::assertSelectorTextContains('body', 'incorrect');
    }
}
