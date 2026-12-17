<?php

namespace App\Tests\Acceptance;

use App\Identity\Domain\User;

/** US-02 : Me connecter */
final class Us02MeConnecterTest extends AcceptanceTestCase
{
    public function test_un_utilisateur_peut_se_connecter_avec_son_email_et_son_mot_de_passe(): void
    {
        foreach ([User::ROLE_CUSTOMER => 'client@t.test', User::ROLE_RESTAURATEUR => 'resto@t.test', User::ROLE_ADMIN => 'admin@t.test'] as $role => $email) {
            $this->makeUser($email, $role);
        }
        $this->save();

        foreach (['client@t.test', 'resto@t.test', 'admin@t.test'] as $email) {
            $this->client->request('GET', '/deconnexion');
            $this->client->request('GET', '/connexion');
            $this->client->submitForm('Se connecter', ['_username' => $email, '_password' => 'secret123']);
            self::assertResponseRedirects('/', null, "Connexion de $email");

            $this->client->request('GET', '/');
            $this->client->followRedirects(false);
            self::assertNotNull($this->client->getContainer()->get('security.token_storage')->getToken(), "$email doit être authentifié");
        }
    }

    public function test_un_utilisateur_ne_peut_pas_se_connecter_avec_un_mauvais_mot_de_passe(): void
    {
        $this->makeUser('client@t.test', User::ROLE_CUSTOMER);
        $this->save();

        $this->client->request('GET', '/connexion');
        $this->client->submitForm('Se connecter', ['_username' => 'client@t.test', '_password' => 'mauvais']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('body', 'incorrect');
        $this->client->request('GET', '/mes-commandes');
        self::assertResponseRedirects('http://localhost/connexion');
    }
}
