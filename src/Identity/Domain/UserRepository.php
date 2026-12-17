<?php

namespace App\Identity\Domain;

/** Port de persistance des comptes utilisateurs (implémenté dans Infrastructure). */
interface UserRepository
{
    public function findOneByEmail(string $email): ?User;

    public function save(User $user): void;
}
