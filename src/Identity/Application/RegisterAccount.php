<?php

namespace App\Identity\Application;

use App\Identity\Domain\User;
use App\Identity\Domain\UserRepository;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Création des comptes : client (auto-inscription, R-03) ou restaurateur (créé par un admin, R-02). */
final class RegisterAccount
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    /** US-01 : enregistre un client dont l'identité vient d'être saisie. */
    public function registerCustomer(User $user, string $plainPassword): void
    {
        $user->setRoles([User::ROLE_CUSTOMER]);
        $user->setPassword($this->hasher->hashPassword($user, $plainPassword));
        $this->users->save($user);
    }

    /**
     * US-03 : prépare le compte d'un restaurateur (non enregistré : il l'est avec son restaurant).
     *
     * @throws EmailAlreadyUsed
     */
    public function newRestaurateur(string $email, string $firstName, string $lastName, string $plainPassword, ?string $address): User
    {
        $email = mb_strtolower(trim($email));
        if ($this->users->findOneByEmail($email) !== null) {
            throw new EmailAlreadyUsed();
        }

        $owner = (new User())
            ->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setAddress($address)
            ->setRoles([User::ROLE_RESTAURATEUR]);
        $owner->setPassword($this->hasher->hashPassword($owner, $plainPassword));

        return $owner;
    }
}
