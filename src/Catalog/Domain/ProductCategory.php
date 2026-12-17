<?php

namespace App\Catalog\Domain;

/** R-11 : il existe 4 rubriques. */
enum ProductCategory: string
{
    case Starter = 'Entrées';
    case Main = 'Plats';
    case Dessert = 'Desserts';
    case Drink = 'Boissons';

    public function emoji(): string
    {
        return match ($this) {
            self::Starter => '🥗',
            self::Main => '🍲',
            self::Dessert => '🍰',
            self::Drink => '🥤',
        };
    }
}
