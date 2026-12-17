<?php

namespace App\Ordering\UI\Http;

use App\Ordering\Domain\OrderRefused;
use App\Catalog\Domain\Product;
use App\Ordering\Application\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[Route('/panier')]
final class CartController extends AbstractController
{
    public function __construct(private readonly CartService $cart)
    {
    }

    /** US-12 */
    #[Route('', name: 'cart_show')]
    public function show(): Response
    {
        $restaurant = $this->cart->getRestaurant();

        return $this->render('cart/show.html.twig', [
            'items' => $this->cart->getItems(),
            'restaurant' => $restaurant,
            'total' => $this->cart->getTotalCents(),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'cart_add', methods: ['POST'])]
    public function add(Product $product, Request $request): Response
    {
        $this->checkCsrf($request);
        $restaurant = $product->getRestaurant();
        if (!$restaurant->isOpenAt(new \DateTimeImmutable()) || !$product->isAvailable()) { // R-05, R-12
            throw $this->createNotFoundException();
        }

        try {
            $this->cart->add($product);
        } catch (OrderRefused) { // R-13 : on prévient et on demande si on vide le panier
            return $this->redirectToRoute('cart_conflict', ['id' => $product->getId()]);
        }

        $this->addFlash('success', '« ' . $product->getName() . ' » ajouté au panier');

        return $this->redirectToRoute('app_restaurant', ['id' => $restaurant->getId()]);
    }

    /** R-13 : page de confirmation (GET : peut être rechargée sans renvoyer de formulaire). */
    #[Route('/conflit/{id}', name: 'cart_conflict', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function conflict(Product $product): Response
    {
        $current = $this->cart->getRestaurant();
        if (!$product->getRestaurant()->isOpenAt(new \DateTimeImmutable()) || !$product->isAvailable()) {
            throw $this->createNotFoundException();
        }
        // Plus de conflit (panier vide ou déjà chez ce restaurant) : retour à la carte.
        if ($current === null || $current->getId() === $product->getRestaurant()->getId()) {
            return $this->redirectToRoute('app_restaurant', ['id' => $product->getRestaurant()->getId()]);
        }

        return $this->render('cart/conflict.html.twig', ['product' => $product, 'current' => $current]);
    }

    #[Route('/remplacer/{id}', name: 'cart_replace', methods: ['POST'])]
    public function replace(Product $product, Request $request): Response
    {
        $this->checkCsrf($request);
        if (!$product->getRestaurant()->isOpenAt(new \DateTimeImmutable()) || !$product->isAvailable()) {
            throw $this->createNotFoundException();
        }
        $this->cart->replaceWith($product);
        $this->addFlash('success', 'Nouveau panier créé chez ' . $product->getRestaurant()->getName() . '');

        return $this->redirectToRoute('app_restaurant', ['id' => $product->getRestaurant()->getId()]);
    }

    #[Route('/quantite/{id}', name: 'cart_quantity', methods: ['POST'])]
    public function quantity(Product $product, Request $request): Response
    {
        $this->checkCsrf($request);
        $this->cart->setQuantity($product, $request->request->getInt('quantity'));

        return $this->redirectToRoute('cart_show');
    }

    #[Route('/vider', name: 'cart_clear', methods: ['POST'])]
    public function clear(Request $request): Response
    {
        $this->checkCsrf($request);
        $this->cart->clear();

        return $this->redirectToRoute('cart_show');
    }

    private function checkCsrf(Request $request): void
    {
        if (!$this->isCsrfTokenValid('cart', $request->request->getString('_token'))) {
            throw new AccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
