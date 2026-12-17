<?php

namespace App\Identity\Application;

final class EmailAlreadyUsed extends \DomainException
{
    public function __construct()
    {
        parent::__construct('Cet e-mail est déjà utilisé.');
    }
}
