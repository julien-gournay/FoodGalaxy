<?php

namespace App\Catalog\Infrastructure\Doctrine;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineProductRepository implements ProductRepository
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function find(int $id): ?Product
    {
        return $this->em->getRepository(Product::class)->find($id);
    }

    public function save(Product $product): void
    {
        $this->em->persist($product);
        $this->em->flush();
    }
}
