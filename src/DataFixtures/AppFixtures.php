<?php

namespace App\DataFixtures;

use App\Entity\Order;
use App\Entity\OrderStatus;
use App\Entity\Product;
use App\Entity\ProductCategory as C;
use App\Entity\Restaurant;
use App\Entity\User;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/** Données de démo. Tous les mots de passe : « password ». */
class AppFixtures extends Fixture
{
    private const PHOTOS = [
        'Salade de lentilles' => 'salade',
        'Quenelle de brochet' => 'saumon',
        'Andouillette façon mère Lyonnaise' => 'porc',
        'Tarte à la praline rose' => 'gateau',
        'Tartare de bœuf (rupture)' => 'steak',
        'Margherita' => 'margherita',
        'Reine' => 'reine',
        'Diavola' => 'diavola',
        'Tiramisu' => 'tiramisu',
        'Soupe miso' => 'ramen',
        'Plateau 12 sushis' => 'sushis',
        'Chirashi saumon' => 'bowl',
        'Mochi glacé' => 'dessert',
        'Cheese Galaxy' => 'cheeseburger',
    ];

    private const COVERS = ['bistrot' => 'bistrot', 'pizza' => 'pizza', 'sushi' => 'sushi', 'burger' => 'burger'];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $this->user($manager, 'admin@foodgalaxy.test', 'Ops', 'Olivier', [User::ROLE_ADMIN]);
        $this->user($manager, 'client@foodgalaxy.test', 'Dupont', 'Camille', [User::ROLE_CUSTOMER], '8 place Gabriel Péri, 69007 Lyon');

        $restaurants = [
            ['Le Bistrot de la Guill\'', 'Française', '12 rue de Marseille, 69007 Lyon', 1500, true, 'bistrot@foodgalaxy.test', 'Martin', 'Paul', [
                ['Salade de lentilles', 'Lentilles du Puy, lardons, œuf mollet', 780, C::Starter],
                ['Quenelle de brochet', 'Sauce Nantua, riz pilaf', 1650, C::Main],
                ['Andouillette façon mère Lyonnaise', 'Moutarde à l\'ancienne, gratin dauphinois', 1790, C::Main],
                ['Tarte à la praline rose', 'La spécialité lyonnaise !', 690, C::Dessert],
                ['Côtes du Rhône (verre)', '15 cl', 450, C::Drink],
                ['Tartare de bœuf (rupture)', 'Servi avec frites maison', 1850, C::Main, false],
            ]],
            ['Pizza Planète', 'Pizza', '5 cours Gambetta, 69007 Lyon', 1200, true, 'pizza@foodgalaxy.test', 'Rossi', 'Luca', [
                ['Margherita', 'Tomate, mozzarella, basilic', 950, C::Main],
                ['Reine', 'Jambon, champignons, mozzarella', 1190, C::Main],
                ['Diavola', 'Salami piquant, mozzarella', 1250, C::Main],
                ['Tiramisu', 'Fait maison', 590, C::Dessert],
                ['Limonade italienne', '33 cl', 320, C::Drink],
            ]],
            ['Sushi Comète', 'Japonaise', '27 avenue Jean Jaurès, 69007 Lyon', 2000, true, 'sushi@foodgalaxy.test', 'Tanaka', 'Aiko', [
                ['Soupe miso', 'Tofu, algues', 450, C::Starter],
                ['Plateau 12 sushis', 'Assortiment du chef', 1890, C::Main],
                ['Chirashi saumon', 'Riz vinaigré, saumon, avocat', 1690, C::Main],
                ['Mochi glacé', 'Thé vert', 550, C::Dessert],
                ['Thé glacé maison', '33 cl', 350, C::Drink],
            ]],
            ['Burger Nébuleuse', 'Burger', '3 rue de Gerland, 69007 Lyon', 1000, false, 'burger@foodgalaxy.test', 'Durand', 'Léa', [
                ['Cheese Galaxy', 'Steak, cheddar, oignons confits', 1290, C::Main],
            ]],
        ];

        $built = [];
        foreach ($restaurants as [$name, $cuisine, $address, $min, $open, $email, $last, $first, $products]) {
            $owner = $this->user($manager, $email, $last, $first, [User::ROLE_RESTAURATEUR], $address);
            $restaurant = (new Restaurant())
                ->setName($name)->setCuisineType($cuisine)->setAddress($address)
                ->setMinimumOrderCents($min)->setOpen($open)->setOwner($owner)
                ->setImage('photos/' . self::COVERS[strstr($email, '@', true)] . '.jpg');
            $manager->persist($restaurant);
            // Horaires larges pour que la démo reste ouverte toute la journée, 7 j/7 (modifiables dans l'espace pro).
            $restaurant->setSchedule(array_map(
                fn (int $d) => ['day' => $d, 'opens' => '07:00', 'closes' => '23:30'],
                range(1, 7),
            ));
            $built[$email] = ['restaurant' => $restaurant, 'products' => []];

            foreach ($products as $p) {
                [$pName, $desc, $price, $category] = $p;
                $available = $p[4] ?? true;
                $photo = self::PHOTOS[$pName] ?? null;
                $manager->persist(
                    $built[$email]['products'][] = (new Product($restaurant))->setName($pName)->setDescription($desc)
                        ->setPriceCents($price)->setCategory($category)->setAvailable($available)
                        ->setImage($photo ? "photos/$photo.jpg" : null)
                );
            }
        }

        $this->demoOrders($manager, $built);
        $manager->flush();
    }

    /** Historique réaliste sur 7 jours + quelques commandes du jour à traiter (dashboard et page commandes). */
    private function demoOrders(ObjectManager $manager, array $built): void
    {
        $customers = [
            $this->user($manager, 'lea@foodgalaxy.test', 'Martin', 'Léa', [User::ROLE_CUSTOMER], '14 rue Pasteur, 69007 Lyon'),
            $this->user($manager, 'hugo@foodgalaxy.test', 'Bernard', 'Hugo', [User::ROLE_CUSTOMER], '3 rue de Marseille, 69007 Lyon'),
            $this->user($manager, 'sarah@foodgalaxy.test', 'Cohen', 'Sarah', [User::ROLE_CUSTOMER], '21 avenue Berthelot, 69007 Lyon'),
        ];
        $now = new \DateTimeImmutable();
        $seed = 7;
        $rand = function (int $max) use (&$seed): int { $seed = ($seed * 1103515245 + 12345) & 0x7fffffff; return $seed % $max; };

        foreach (['pizza@foodgalaxy.test' => 9, 'bistrot@foodgalaxy.test' => 6, 'sushi@foodgalaxy.test' => 4] as $email => $count) {
            ['restaurant' => $restaurant, 'products' => $products] = $built[$email];
            $available = array_values(array_filter($products, fn (Product $p) => $p->isAvailable()));

            for ($i = 0; $i < $count; $i++) {
                $createdAt = $now->modify('-' . (1 + $rand(6)) . ' days')->setTime(11 + $rand(10), $rand(60));
                $this->makeOrder($manager, $customers[$rand(3)], $restaurant, $available, $createdAt, $rand, $i % 7 === 6 ? OrderStatus::Rejected : OrderStatus::Completed);
            }
        }

        // Aujourd'hui, pour la démo des statuts : nouvelles / en préparation / prête.
        ['restaurant' => $pizza, 'products' => $pp] = $built['pizza@foodgalaxy.test'];
        $pp = array_values(array_filter($pp, fn (Product $p) => $p->isAvailable()));
        $this->makeOrder($manager, $customers[0], $pizza, $pp, $now->modify('-4 minutes'), $rand, OrderStatus::Pending, 'Sonnez à l\'interphone « Martin », 3e étage.');
        $this->makeOrder($manager, $customers[1], $pizza, $pp, $now->modify('-9 minutes'), $rand, OrderStatus::Pending);
        $this->makeOrder($manager, $customers[2], $pizza, $pp, $now->modify('-22 minutes'), $rand, OrderStatus::Preparing);
        $this->makeOrder($manager, $customers[0], $pizza, $pp, $now->modify('-41 minutes'), $rand, OrderStatus::Ready);
    }

    /** @param list<Product> $products */
    private function makeOrder(ObjectManager $manager, User $customer, Restaurant $restaurant, array $products, \DateTimeImmutable $createdAt, callable $rand, OrderStatus $final, ?string $note = null): void
    {
        $order = new Order($customer, $restaurant, $createdAt);
        $order->setNote($note);
        $total = 0;
        $picked = [];
        do { // au moins le minimum de commande (R-14)
            $p = $products[$rand(count($products))];
            $q = 1 + $rand(2);
            $picked[$p->getId() ?? spl_object_id($p)] = [$p, ($picked[$p->getId() ?? spl_object_id($p)][1] ?? 0) + $q];
            $total += $p->getPriceCents() * $q;
        } while ($total < $restaurant->getMinimumOrderCents());
        foreach ($picked as [$product, $quantity]) {
            $order->addLine($product, $quantity);
        }

        $t = $createdAt;
        $steps = match ($final) {
            OrderStatus::Pending => [],
            OrderStatus::Rejected => [OrderStatus::Rejected],
            OrderStatus::Preparing => [OrderStatus::Preparing],
            OrderStatus::Ready => [OrderStatus::Preparing, OrderStatus::Ready],
            OrderStatus::Completed => [OrderStatus::Preparing, OrderStatus::Ready, OrderStatus::Completed],
        };
        foreach ($steps as $step) {
            $t = $t->modify('+6 minutes');
            $order->transitionTo($step, $t, $step === OrderStatus::Preparing ? 20 : null);
        }
        $manager->persist($order);
    }

    private function user(ObjectManager $manager, string $email, string $last, string $first, array $roles, ?string $address = null): User
    {
        $user = (new User())->setEmail($email)->setLastName($last)->setFirstName($first)->setRoles($roles)->setAddress($address);
        $user->setPassword($this->hasher->hashPassword($user, 'password'));
        $manager->persist($user);

        return $user;
    }
}
