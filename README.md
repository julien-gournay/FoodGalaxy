# FoodGalaxy 🪐

Plateforme de livraison de repas pour restaurants indépendants lyonnais (Symfony 7.4, Twig, Doctrine, SQLite).
Design « galaxie cartoon », mobile first (barre de navigation en bas sur mobile, menu en haut sur ordinateur).

## Lancer le projet

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction   # données de démo
php -S 127.0.0.1:8000 -t public
```

Puis ouvrir http://127.0.0.1:8000

## Comptes de démo (mot de passe : `password`)

| Rôle | E-mail |
|---|---|
| Admin | admin@foodgalaxy.test |
| Client | client@foodgalaxy.test |
| Restaurateur (Bistrot, ouvert) | bistrot@foodgalaxy.test |
| Restaurateur (Pizza, ouvert) | pizza@foodgalaxy.test |
| Restaurateur (Sushi, ouvert) | sushi@foodgalaxy.test |
| Restaurateur (Burger, fermé) | burger@foodgalaxy.test |

## Espace restaurateur (`/pro`)

Tableau de bord (CA du jour et de la semaine, panier moyen, plats les plus vendus), commandes en deux colonnes
(liste à gauche, détail et actions à droite : accepter avec un temps de préparation, prête, terminée, refuser),
carte, horaires d'ouverture (jusqu'à 2 créneaux par jour) et réglages. Un restaurant prend des commandes si
l'interrupteur est sur « ouvert » **et** qu'on est dans ses horaires (sans horaires : seul l'interrupteur compte).

## Tests

```bash
php bin/phpunit
```

## Architecture (Domain-Driven Design)

Le code est découpé en **contextes délimités** (`src/<Contexte>/`), chacun organisé en 4 couches :

```
src/
├── Identity/   comptes et authentification (User)
├── Catalog/    restaurants, horaires, carte (Restaurant, OpeningSlot, Product, ProductCategory)
├── Ordering/   panier, commandes, cycle de vie, statistiques (Order, OrderLine, OrderStatus, OrderFactory)
└── Shared/     transverse (extension Twig, fixtures de démo)
    └── <Contexte>/
        ├── Domain/          entités, enums, services et exceptions métier, interfaces de repositories (ports)
        ├── Application/     cas d'usage (PlaceOrder, CreateRestaurant, UpdateOpeningHours…)
        ├── Infrastructure/  adaptateurs : repositories Doctrine, panier en session, stockage des photos
        └── UI/              contrôleurs HTTP et formulaires Symfony
```

Règle de dépendance : `UI → Application → Domain` et `Infrastructure → Domain/Application`.
Le Domain ne connaît ni l'Application, ni l'Infrastructure, ni l'UI (vérifié par
`tests/Architecture/LayerDependenciesTest.php`). Les repositories sont des interfaces du Domain
(`OrderRepository`…) implémentées dans `Infrastructure/Doctrine`.

Compromis assumés : les entités gardent leurs attributs de mapping Doctrine, et les agrégats d'un contexte
référencent directement ceux d'un autre (ex. `Order` → `Restaurant`, `User`) plutôt que par identifiant.

## Où sont les règles métier ?

| Règles | Code |
|---|---|
| R-05, R-12, R-13, R-14, R-15, R-16 (validation d'une commande) | `Ordering/Domain/OrderFactory.php`, cas d'usage `Ordering/Application/PlaceOrder.php` |
| R-13 (un panier = un restaurant) | `Ordering/Application/CartService.php` |
| R-01, R-02 (1 restaurateur = 1 restaurant, créé par l'admin) | `Restaurant::$owner` (OneToOne), `Catalog/Application/CreateRestaurant.php` |
| R-06, R-11, R-12 (visibilité, rubriques, rupture) | `Catalog/Domain/Restaurant::getMenu`, `ProductCategory`, `Catalog/Infrastructure/Doctrine/DoctrineRestaurantRepository::findOpen` |
| R-17, R-18 (visibilité des commandes) | `Ordering/Domain/OrderRepository` (+ impl. Doctrine), `OrderController`, `ProOrderController` |
