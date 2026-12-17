<?php

namespace App\Catalog\UI\Http;

use App\Catalog\Domain\Restaurant;
use App\Catalog\UI\Form\AdminRestaurantType;
use App\Catalog\Domain\RestaurantRepository;
use App\Catalog\Application\CreateRestaurant;
use App\Identity\Application\EmailAlreadyUsed;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class AdminController extends AbstractController
{
    #[Route('', name: 'admin_restaurants')]
    public function index(RestaurantRepository $restaurants): Response
    {
        return $this->render('admin/index.html.twig', ['restaurants' => $restaurants->findAllByName()]);
    }

    /**
     * US-03 : créer un restaurant avec son restaurateur (R-01, R-02).
     * Le restaurateur reçoit un compte distinct ; un compte = un seul restaurant (OneToOne).
     */
    #[Route('/restaurants/nouveau', name: 'admin_restaurant_new')]
    public function new(
        Request $request,
        CreateRestaurant $createRestaurant,
    ): Response {
        $restaurant = new Restaurant();
        $form = $this->createForm(AdminRestaurantType::class, $restaurant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $createRestaurant(
                    $restaurant,
                    $form->get('ownerEmail')->getData(),
                    $form->get('ownerFirstName')->getData(),
                    $form->get('ownerLastName')->getData(),
                    $form->get('ownerPassword')->getData(),
                );
                $this->addFlash('success', sprintf('« %s » a rejoint la galaxie', $restaurant->getName()));

                return $this->redirectToRoute('admin_restaurants');
            } catch (EmailAlreadyUsed $e) {
                $form->get('ownerEmail')->addError(new FormError($e->getMessage()));
            }
        }

        return $this->render('admin/new.html.twig', ['form' => $form]);
    }
}
