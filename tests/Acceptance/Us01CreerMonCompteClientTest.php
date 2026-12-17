<?php

namespace App\Tests\Acceptance;

use App\Identity\Domain\User;

/** US-01 : Créer mon compte client (R-03) */
final class Us01CreerMonCompteClientTest extends AcceptanceTestCase
{
    private const CHAMPS = [
        'registration[lastName]' => 'Durand', 'registration[firstName]' => 'Zoé', 'registration[email]' => 'zoe@t.test',
        'registration[address]' => '3 rue X, Lyon', 'registration[plainPassword]' => 'secret123',
    ];

    private function nbUtilisateurs(): int
    {
        $this->em->clear();

        return $this->em->getRepository(User::class)->count([]);
    }

    public function test_un_visiteur_peut_creer_un_compte_avec_nom_prenom_email_adresse_et_mot_de_passe(): void
    {
        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', self::CHAMPS);

        self::assertResponseRedirects();
        $this->em->clear();
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => 'zoe@t.test']);
        self::assertNotNull($user);
        self::assertSame(['Durand', 'Zoé', '3 rue X, Lyon'], [$user->getLastName(), $user->getFirstName(), $user->getAddress()]);
        self::assertTrue($user->isCustomer());
        self::assertNotSame('secret123', $user->getPassword(), 'Le mot de passe doit être haché.');
    }

    public function test_un_visiteur_ne_peut_pas_creer_un_compte_si_un_champ_obligatoire_est_manquant(): void
    {
        foreach (array_keys(self::CHAMPS) as $champ) {
            $this->client->request('GET', '/inscription');
            $this->client->submitForm('Créer mon compte', [$champ => ''] + self::CHAMPS);

            self::assertResponseStatusCodeSame(422, "Champ « $champ » vide : le formulaire est réaffiché avec ses erreurs, sans erreur serveur.");
            self::assertSelectorTextContains('body', 'Ce champ est obligatoire');
        }
        self::assertSame(0, $this->nbUtilisateurs());
    }

    public function test_un_visiteur_ne_peut_pas_creer_un_compte_avec_un_email_deja_utilise(): void
    {
        $this->makeUser('zoe@t.test', User::ROLE_CUSTOMER);
        $this->save();

        $this->client->request('GET', '/inscription');
        $this->client->submitForm('Créer mon compte', self::CHAMPS);

        self::assertSelectorTextContains('body', 'déjà utilisé');
        self::assertSame(1, $this->nbUtilisateurs());
    }

    public function test_un_visiteur_sans_compte_ne_peut_pas_valider_une_commande(): void
    {
        $r = $this->makeRestaurant('Pizza', 'resto@t.test', true, 0);
        $p = $this->makeProduct($r, 'Reine', 1200);
        $this->save();

        $this->addToCart($p);
        $this->validateCart($r);

        self::assertResponseRedirects('http://localhost/connexion');
        self::assertCount(0, $this->orders());
    }
}
