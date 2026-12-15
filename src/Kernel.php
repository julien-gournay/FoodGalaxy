<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\HttpKernel\Kernel as BaseKernel;

class Kernel extends BaseKernel
{
    use MicroKernelTrait;

    /** Lyon : les horaires d'ouverture et les dates de commande sont en heure de Paris. */
    public function boot(): void
    {
        date_default_timezone_set('Europe/Paris');
        parent::boot();
    }
}
