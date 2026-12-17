<?php

namespace App\Catalog\UI\Http;

use App\Catalog\Application\ToggleProductAvailability;
use App\Catalog\Application\ToggleRestaurantOpening;
use App\Catalog\Application\UpdateOpeningHours;
use App\Catalog\Domain\Product;
use App\Catalog\Domain\ProductRepository;
use App\Catalog\Domain\Restaurant;
use App\Catalog\Domain\RestaurantRepository;
use App\Catalog\Infrastructure\PhotoStorage;
use App\Identity\Domain\User;
use App\Catalog\UI\Form\MinimumOrderType;
use App\Catalog\UI\Form\ProductType;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Espace restaurateur. R-01 : chacun ne gère que SON restaurant. */
#[Route('/pro')]
final class ProController extends AbstractController
{
    public function __construct(
        private readonly RestaurantRepository $restaurants,
        private readonly ProductRepository $products,
        private readonly PhotoStorage $photos,
    ) {
    }

    /** US-04 : interrupteur ouvert / fermé. */
    #[Route('/ouverture', name: 'pro_toggle_open', methods: ['POST'])]
    public function toggleOpen(Request $request, ToggleRestaurantOpening $toggle, #[CurrentUser] User $user): Response
    {
        $this->checkCsrf($request);
        $restaurant = $this->restaurantOf($user);
        $this->addFlash('success', $toggle($restaurant) ? 'Restaurant ouvert aux commandes' : 'Restaurant fermé : plus de commandes');

        return $this->redirectToRoute($request->request->getString('back') === 'orders' ? 'pro_orders' : 'pro_dashboard');
    }

    /** US-05 : minimum de commande, et photo de couverture. */
    #[Route('/reglages', name: 'pro_settings')]
    public function settings(Request $request, ValidatorInterface $validator, #[CurrentUser] User $user): Response
    {
        $restaurant = $this->restaurantOf($user);
        $form = $this->createForm(MinimumOrderType::class, $restaurant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $photo = $form->get('photo')->getData();
            if ($photo instanceof UploadedFile) {
                $restaurant->setImage($this->photos->store($photo));
            }
            $this->restaurants->save($restaurant);
            $this->addFlash('success', 'Réglages enregistrés');

            return $this->redirectToRoute('pro_settings');
        }

        return $this->render('pro/settings.html.twig', ['restaurant' => $restaurant, 'form' => $form]);
    }

    /** Horaires d'ouverture : jusqu'à deux créneaux par jour (midi / soir). */
    #[Route('/horaires', name: 'pro_hours')]
    public function hours(Request $request, UpdateOpeningHours $updateHours, #[CurrentUser] User $user): Response
    {
        $restaurant = $this->restaurantOf($user);
        $errors = [];

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request);
            $errors = $updateHours($restaurant, $request->request->all('hours'));
            if (!$errors) {
                $this->addFlash('success', $restaurant->hasSchedule() ? 'Horaires enregistrés' : 'Horaires supprimés : seul l’interrupteur ouvert/fermé compte');

                return $this->redirectToRoute('pro_hours');
            }
            $this->addFlash('error', 'Certains horaires sont invalides.');
        }

        $rows = [];
        foreach ($restaurant->getHoursByDay() as $day => $slots) {
            $rows[$day] = ['label' => UpdateOpeningHours::DAYS[$day], 'slots' => array_pad($slots, 2, null)];
        }

        return $this->render('pro/hours.html.twig', ['restaurant' => $restaurant, 'rows' => $rows, 'errors' => $errors]);
    }

    #[Route('/produits', name: 'pro_products')]
    public function products(#[CurrentUser] User $user): Response
    {
        return $this->render('pro/products.html.twig', ['restaurant' => $this->restaurantOf($user)]);
    }

    /** US-06 */
    #[Route('/produits/nouveau', name: 'pro_product_new')]
    public function newProduct(Request $request, #[CurrentUser] User $user): Response
    {
        $product = new Product($this->restaurantOf($user));

        return $this->editProduct($request, $product, 'Produit ajouté à ta carte');
    }

    /** US-07 : modifier un produit et son prix (R-16 : sans effet sur les commandes passées). */
    #[Route('/produits/{id}/modifier', name: 'pro_product_edit', requirements: ['id' => '\d+'])]
    public function edit(Request $request, Product $product, #[CurrentUser] User $user): Response
    {
        $this->assertOwns($user, $product);

        return $this->editProduct($request, $product, 'Produit mis à jour');
    }

    /** US-08 : masquer / réafficher un produit en rupture. */
    #[Route('/produits/{id}/disponibilite', name: 'pro_product_toggle', methods: ['POST'], requirements: ['id' => '\d+'])]
    public function toggleAvailability(Request $request, Product $product, ToggleProductAvailability $toggle, #[CurrentUser] User $user): Response
    {
        $this->checkCsrf($request);
        $this->assertOwns($user, $product);
        $toggle($product);

        return $this->redirectToRoute('pro_products');
    }

    private function editProduct(Request $request, Product $product, string $message): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($photo = $form->get('photo')->getData()) {
                $product->setImage($this->photos->store($photo));
            }
            $this->products->save($product);
            $this->addFlash('success', $message);

            return $this->redirectToRoute('pro_products');
        }

        return $this->render('pro/product_form.html.twig', ['form' => $form, 'product' => $product]);
    }

    private function restaurantOf(User $user): Restaurant
    {
        return $user->getRestaurant() ?? throw $this->createAccessDeniedException('Aucun restaurant rattaché à ce compte.');
    }

    private function assertOwns(User $user, Product $product): void
    {
        if ($product->getRestaurant() !== $this->restaurantOf($user)) {
            throw $this->createAccessDeniedException();
        }
    }

    private function checkCsrf(Request $request): void
    {
        if (!$this->isCsrfTokenValid('pro', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
    }
}
