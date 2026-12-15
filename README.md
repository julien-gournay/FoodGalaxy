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

## Où sont les règles métier ?

| Règles | Code |
|---|---|
| R-05, R-12, R-13, R-14, R-15, R-16 (validation d'une commande) | `src/Domain/OrderFactory.php` |
| R-13 (un panier = un restaurant) | `src/Service/CartService.php` |
| R-01, R-02 (1 restaurateur = 1 restaurant, créé par l'admin) | `Restaurant::$owner` (OneToOne), `AdminController` |
| R-06, R-11, R-12 (visibilité, rubriques, rupture) | `RestaurantRepository::findOpen`, `Restaurant::getMenu`, `ProductCategory` |
| R-17, R-18 (visibilité des commandes) | `OrderRepository`, `OrderController`, `ProController` |

Les prix sont stockés en centimes (entiers) pour rester justes au centime près.
