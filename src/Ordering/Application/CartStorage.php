<?php

namespace App\Ordering\Application;

/** Port : où le panier est conservé entre deux requêtes (implémenté en session). */
interface CartStorage
{
    /** @return array{restaurant: ?int, items: array<int, int>} */
    public function read(): array;

    /** @param array{restaurant: ?int, items: array<int, int>} $data */
    public function write(array $data): void;

    public function clear(): void;
}
