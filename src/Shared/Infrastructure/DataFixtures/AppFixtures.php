<?php

namespace App\Shared\Infrastructure\DataFixtures;

use App\Ordering\Domain\Order;
use App\Ordering\Domain\OrderStatus;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductCategory as C;
use App\Catalog\Domain\Restaurant;
use App\Identity\Domain\User;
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
        'Salade grecque' => 'salade',
        'Bowl vitalité' => 'bowl',
        'Cookie tout chocolat' => 'dessert',
        'Fondant au chocolat' => 'gateau',
        'Spaghetti alla carbonara' => 'italienne',
        'Burger Supernova' => 'cheeseburger',
        'Burger Comète' => 'burger-cat',
        'Poulet tikka masala' => 'indienne',
        'Assiette mezzé' => 'libanaise',
        'Tacos al pastor' => 'mexicaine',
        'Buddha bowl' => 'vegetarienne',
        'Ramen tonkotsu' => 'ramen',
        'Saumon grillé' => 'saumon',
        'Entrecôte frites' => 'steak',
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
            ['Trattoria Andromède', 'Italienne', '9 rue de la République, 69002 Lyon', 1800, true, 'trattoria@foodgalaxy.test', 'Conti', 'Marco', [
                ['Burrata crémeuse', 'Tomates confites, roquette', 920, C::Starter],
                ['Spaghetti alla carbonara', 'Guanciale, pecorino, œuf', 1450, C::Main],
                ['Lasagnes maison', 'Bœuf mijoté, béchamel, parmesan', 1490, C::Main],
                ['Panna cotta', 'Coulis de fruits rouges', 650, C::Dessert],
                ['San Pellegrino', '50 cl', 380, C::Drink],
            ]],
            ['Tikka Saturne', 'Indienne', '18 rue Paul Bert, 69003 Lyon', 1800, true, 'tikka@foodgalaxy.test', 'Sharma', 'Priya', [
                ['Samoussas légumes', '3 pièces, chutney menthe', 550, C::Starter],
                ['Poulet tikka masala', 'Sauce tomate crémeuse, riz basmati', 1590, C::Main],
                ['Dal tadka', 'Lentilles, épices douces, naan', 1290, C::Main],
                ['Gulab jamun', '3 pièces', 520, C::Dessert],
                ['Lassi mangue', '33 cl', 420, C::Drink],
            ]],
            ['Mezzé Orion', 'Libanaise', '6 place Bellecour, 69002 Lyon', 1500, true, 'mezze@foodgalaxy.test', 'Haddad', 'Karim', [
                ['Houmous & pain pita', 'Pois chiches, tahini, huile d\'olive', 600, C::Starter],
                ['Assiette mezzé', 'Houmous, taboulé, falafels, moutabal', 1590, C::Main],
                ['Chawarma poulet', 'Galette, ail, pickles', 1190, C::Main],
                ['Baklava', '4 pièces', 580, C::Dessert],
                ['Jus de grenade', '25 cl', 400, C::Drink],
            ]],
            ['Tacos Cosmos', 'Mexicaine', '22 rue Mercière, 69002 Lyon', 1400, true, 'tacos@foodgalaxy.test', 'Garcia', 'Diego', [
                ['Guacamole & nachos', 'Avocat frais, citron vert', 690, C::Starter],
                ['Tacos al pastor', '3 tacos, porc mariné, ananas', 1290, C::Main],
                ['Burrito poulet', 'Riz, haricots, fromage, salsa', 1350, C::Main],
                ['Churros', 'Sauce chocolat', 550, C::Dessert],
                ['Limonade citron vert', '33 cl', 380, C::Drink],
            ]],
            ['Green Nova', 'Végétarienne', '14 rue de Condé, 69002 Lyon', 1300, true, 'green@foodgalaxy.test', 'Lefèvre', 'Inès', [
                ['Salade grecque', 'Feta, olives, concombre', 790, C::Starter],
                ['Buddha bowl', 'Quinoa, patate douce, pois chiches, avocat', 1390, C::Main],
                ['Bowl vitalité', 'Riz complet, légumes rôtis, houmous', 1290, C::Main],
                ['Cookie tout chocolat', 'Pépites de chocolat noir', 350, C::Dessert],
                ['Smoothie vert', 'Épinards, pomme, gingembre', 480, C::Drink],
            ]],
            ['Burger Supernova', 'Burger', '31 rue Sainte-Catherine, 69001 Lyon', 1200, true, 'supernova@foodgalaxy.test', 'Moreau', 'Théo', [
                ['Frites cheddar', 'Sauce maison', 490, C::Starter],
                ['Burger Supernova', 'Double steak, bacon, cheddar, sauce BBQ', 1490, C::Main],
                ['Burger Comète', 'Poulet croustillant, salade, mayonnaise', 1290, C::Main],
                ['Fondant au chocolat', 'Cœur coulant', 590, C::Dessert],
                ['Milkshake vanille', '40 cl', 520, C::Drink],
            ]],
            ['Brasserie Voie Lactée', 'Française', '2 quai Saint-Antoine, 69002 Lyon', 2500, true, 'brasserie@foodgalaxy.test', 'Petit', 'Hélène', [
                ['Soupe à l\'oignon', 'Gratinée au comté', 850, C::Starter],
                ['Entrecôte frites', '300 g, sauce au poivre', 2190, C::Main],
                ['Saumon grillé', 'Écrasé de pommes de terre, beurre blanc', 1890, C::Main],
                ['Crème brûlée', 'Vanille de Madagascar', 720, C::Dessert],
                ['Bière blonde locale', '33 cl', 480, C::Drink],
            ]],
            ['Ramen Pulsar', 'Japonaise', '11 rue Garibaldi, 69006 Lyon', 1800, true, 'ramen@foodgalaxy.test', 'Sato', 'Kenji', [
                ['Gyozas poulet', '6 pièces', 650, C::Starter],
                ['Ramen tonkotsu', 'Bouillon de porc, chashu, œuf mariné', 1590, C::Main],
                ['Bowl poulet teriyaki', 'Riz, légumes, sauce teriyaki', 1390, C::Main],
                ['Dorayaki', 'Pâte de haricots rouges', 480, C::Dessert],
                ['Ramune', '20 cl', 390, C::Drink],
            ]],
        ];

        $built = [];
        foreach ($restaurants as [$name, $cuisine, $address, $min, $open, $email, $last, $first, $products]) {
            $owner = $this->user($manager, $email, $last, $first, [User::ROLE_RESTAURATEUR], $address);
            $restaurant = (new Restaurant())
                ->setName($name)->setCuisineType($cuisine)->setAddress($address)
                ->setMinimumOrderCents($min)->setOpen($open)->setOwner($owner)
                ->setImage((self::COVERS[strstr($email, '@', true)] ?? null) ? 'photos/' . self::COVERS[strstr($email, '@', true)] . '.jpg' : null);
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
