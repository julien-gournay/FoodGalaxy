<?php

namespace App\Ordering\Infrastructure\Session;

use App\Ordering\Application\CartStorage;
use Symfony\Component\HttpFoundation\RequestStack;

final class SessionCartStorage implements CartStorage
{
    private const KEY = 'cart';

    public function __construct(private readonly RequestStack $requests)
    {
    }

    public function read(): array
    {
        return $this->requests->getSession()->get(self::KEY, ['restaurant' => null, 'items' => []]);
    }

    public function write(array $data): void
    {
        if ($data['items']) {
            $this->requests->getSession()->set(self::KEY, $data);
        } else {
            $this->clear();
        }
    }

    public function clear(): void
    {
        $this->requests->getSession()->remove(self::KEY);
    }
}
