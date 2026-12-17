<?php

namespace App\Tests\Catalog\Domain;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductCategory;
use App\Catalog\Domain\Restaurant;
use PHPUnit\Framework\TestCase;

/** R-11 / R-12 : la carte est groupée par rubrique et masque les produits en rupture. */
final class MenuTest extends TestCase
{
    public function testMenuIsGroupedByCategoryAndHidesUnavailableProducts(): void
    {
        $r = new Restaurant();
        foreach ([
            ['Tarte', ProductCategory::Dessert, true],
            ['Soupe', ProductCategory::Starter, true],
            ['Tartare', ProductCategory::Main, false],
        ] as [$name, $cat, $available]) {
            $r->getProducts()->add((new Product($r))->setName($name)->setCategory($cat)->setAvailable($available));
        }

        $menu = $r->getMenu();

        self::assertSame(['Entrées', 'Desserts'], array_keys($menu)); // pas de rubrique « Plats » : tout y est masqué
        self::assertSame('Soupe', $menu['Entrées'][0]->getName());
    }

    public function testThereAreExactlyFourCategories(): void
    {
        self::assertCount(4, ProductCategory::cases());
    }
}
