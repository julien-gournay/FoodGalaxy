<?php

namespace App\Catalog\Application;

use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;

/** Horaires d'ouverture : jusqu'à deux créneaux par jour (midi / soir). */
final class UpdateOpeningHours
{
    public const DAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

    public function __construct(private readonly RestaurantRepository $restaurants)
    {
    }

    /**
     * Valide la saisie ; si elle est correcte, remplace les horaires du restaurant.
     *
     * @param array<int, array<int, array{opens?: mixed, closes?: mixed}>> $input saisie par jour puis par créneau
     *
     * @return array<int, string> erreurs par jour (vide = horaires enregistrés)
     */
    public function __invoke(Restaurant $restaurant, array $input): array
    {
        $errors = [];
        $slots = [];
        foreach (self::DAYS as $day => $label) {
            foreach ([0, 1] as $i) {
                $opens = trim((string) ($input[$day][$i]['opens'] ?? ''));
                $closes = trim((string) ($input[$day][$i]['closes'] ?? ''));
                if ($opens === '' && $closes === '') {
                    continue;
                }
                if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $opens) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $closes)) {
                    $errors[$day] = "$label : indique une heure d'ouverture et de fermeture valides.";
                } elseif ($closes <= $opens) {
                    $errors[$day] = "$label : la fermeture doit être après l'ouverture.";
                } else {
                    $slots[$day][] = ['day' => $day, 'opens' => $opens, 'closes' => $closes];
                }
            }
            if (isset($slots[$day]) && count($slots[$day]) === 2) {
                usort($slots[$day], fn ($a, $b) => $a['opens'] <=> $b['opens']);
                if ($slots[$day][0]['closes'] > $slots[$day][1]['opens']) {
                    $errors[$day] = "$label : les deux créneaux se chevauchent.";
                }
            }
        }

        if (!$errors) {
            $restaurant->setSchedule($slots ? array_merge(...array_values($slots)) : []);
            $this->restaurants->save($restaurant);
        }

        return $errors;
    }
}
