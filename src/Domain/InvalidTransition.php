<?php

namespace App\Domain;

use App\Entity\OrderStatus;

/** Changement de statut interdit par le cycle de vie de la commande. */
final class InvalidTransition extends \DomainException
{
    public static function from(OrderStatus $from, OrderStatus $to): self
    {
        return new self(sprintf('Une commande « %s » ne peut pas passer à « %s ».', mb_strtolower($from->label()), mb_strtolower($to->label())));
    }

    public static function prepTimeRequired(): self
    {
        return new self('Indique un temps de préparation entre 5 et 120 minutes pour accepter la commande.');
    }
}
