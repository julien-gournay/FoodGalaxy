<?php

namespace App\Ordering\Domain;

/**
 * Cycle de vie d'une commande côté restaurant.
 * Pas de livraison pour l'instant (les livreurs arriveront plus tard) : la commande s'arrête à « Terminée ».
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Preparing = 'preparing';
    case Ready = 'ready';
    case Completed = 'completed';
    case Rejected = 'rejected';

    /** Libellé pour le restaurateur. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Nouvelle',
            self::Preparing => 'En préparation',
            self::Ready => 'Prête',
            self::Completed => 'Terminée',
            self::Rejected => 'Refusée',
        };
    }

    /** Libellé pour le client. */
    public function customerLabel(): string
    {
        return match ($this) {
            self::Pending => 'En attente de confirmation',
            self::Preparing => 'En préparation',
            self::Ready => 'Prête',
            self::Completed => 'Terminée',
            self::Rejected => 'Refusée par le restaurant',
        };
    }

    /** Classe CSS de la pastille (warn, info, ok, done, off). */
    public function tone(): string
    {
        return match ($this) {
            self::Pending => 'warn',
            self::Preparing => 'info',
            self::Ready => 'ok',
            self::Completed => 'done',
            self::Rejected => 'off',
        };
    }

    /** @return list<self> */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Preparing, self::Rejected],
            self::Preparing => [self::Ready, self::Rejected],
            self::Ready => [self::Completed],
            self::Completed, self::Rejected => [],
        };
    }

    public function canBecome(self $next): bool
    {
        return in_array($next, $this->allowedNext(), true);
    }

    /** Une commande « active » demande encore une action du restaurant. */
    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Preparing, self::Ready], true);
    }

    /** Compte dans le chiffre d'affaires : acceptée par le restaurant et non annulée. */
    public function countsAsRevenue(): bool
    {
        return in_array($this, [self::Preparing, self::Ready, self::Completed], true);
    }

    /** Position dans la frise (0 = reçue … 3 = terminée) ; null si refusée. */
    public function step(): ?int
    {
        return match ($this) {
            self::Pending => 0,
            self::Preparing => 1,
            self::Ready => 2,
            self::Completed => 3,
            self::Rejected => null,
        };
    }
}
