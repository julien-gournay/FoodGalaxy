<?php

namespace App\Ordering\Domain;

/** Une commande (ou un ajout au panier) refusé par une règle métier. */
final class OrderRefused extends \DomainException
{
    public const EMPTY_CART = 'empty_cart';
    public const RESTAURANT_CLOSED = 'restaurant_closed';
    public const PRODUCT_UNAVAILABLE = 'product_unavailable';
    public const MINIMUM_NOT_REACHED = 'minimum_not_reached';
    public const OTHER_RESTAURANT = 'other_restaurant';

    private function __construct(string $message, public readonly string $reason)
    {
        parent::__construct($message);
    }

    public static function emptyCart(): self
    {
        return new self('Ton panier est vide.', self::EMPTY_CART);
    }

    /** R-05 */
    public static function restaurantClosed(string $restaurant): self
    {
        return new self(sprintf('%s est fermé pour le moment : impossible de commander.', $restaurant), self::RESTAURANT_CLOSED);
    }

    /** R-12 */
    public static function productUnavailable(string $product): self
    {
        return new self(sprintf('« %s » n\'est plus disponible. Retire-le de ton panier.', $product), self::PRODUCT_UNAVAILABLE);
    }

    /** R-14 : le message indique le montant manquant. */
    public static function minimumNotReached(int $minimumCents, int $totalCents): self
    {
        return new self(
            sprintf(
                'Le minimum de commande est de %s : il te manque %s.',
                self::euros($minimumCents),
                self::euros($minimumCents - $totalCents),
            ),
            self::MINIMUM_NOT_REACHED,
        );
    }

    /** R-13 */
    public static function otherRestaurant(): self
    {
        return new self('Un panier ne peut contenir que les produits d\'un seul restaurant.', self::OTHER_RESTAURANT);
    }

    private static function euros(int $cents): string
    {
        return number_format($cents / 100, 2, ',', ' ') . ' €';
    }
}
