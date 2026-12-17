<?php

namespace App\Tests\Functional;

use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductCategory;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class DatabaseWebTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->em = static::getContainer()->get(EntityManagerInterface::class);
        $tool = new SchemaTool($this->em);
        $tool->dropDatabase();
        $tool->createSchema($this->em->getMetadataFactory()->getAllMetadata());
    }

    /** Écrit en base puis vide l'identity map : les requêtes relisent des entités fraîches. */
    protected function save(): void
    {
        $this->em->flush();
        $this->em->clear();
    }

    protected function makeUser(string $email, string $role, string $first = 'Test'): User
    {
        $user = (new User())->setEmail($email)->setFirstName($first)->setLastName('User')->setAddress('1 rue du Test, Lyon')->setRoles([$role]);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, 'secret123'));
        $this->em->persist($user);

        return $user;
    }

    protected function makeRestaurant(string $name, string $ownerEmail, bool $open = true, int $minimum = 1000): Restaurant
    {
        $owner = $this->makeUser($ownerEmail, User::ROLE_RESTAURATEUR);
        $r = (new Restaurant())->setName($name)->setAddress('Lyon')->setCuisineType('Pizza')->setOpen($open)->setMinimumOrderCents($minimum)->setOwner($owner);
        $this->em->persist($r);

        return $r;
    }

    protected function makeProduct(Restaurant $r, string $name, int $price, bool $available = true, ProductCategory $category = ProductCategory::Main): Product
    {
        $p = (new Product($r))->setName($name)->setDescription('Miam')->setPriceCents($price)->setCategory($category)->setAvailable($available);
        $this->em->persist($p);

        return $p;
    }

    protected function logIn(string $email): void
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['email' => $email]);
        $this->client->loginUser($user);
    }
}
