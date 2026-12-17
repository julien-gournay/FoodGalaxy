<?php

namespace App\Controller;

use App\Entity\Restaurant;
use App\Entity\User;
use App\Form\AdminRestaurantType;
use App\Repository\RestaurantRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/admin')]
final class AdminController extends AbstractController
{
    #[Route('', name: 'admin_restaurants')]
    public function index(RestaurantRepository $restaurants): Response
    {
        return $this->render('admin/index.html.twig', ['restaurants' => $restaurants->findBy([], ['name' => 'ASC'])]);
    }

    /**
     * US-03 : créer un restaurant avec son restaurateur (R-01, R-02).
     * Le restaurateur reçoit un compte distinct ; un compte = un seul restaurant (OneToOne).
     */
    #[Route('/restaurants/nouveau', name: 'admin_restaurant_new')]
    public function new(
        Request $request,
        EntityManagerInterface $em,
        UserRepository $users,
        UserPasswordHasherInterface $hasher,
    ): Response {
        $restaurant = new Restaurant();
        $form = $this->createForm(AdminRestaurantType::class, $restaurant);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $email = mb_strtolower(trim($form->get('ownerEmail')->getData()));
            if ($users->findOneBy(['email' => $email])) {
                $form->get('ownerEmail')->addError(new FormError('Cet e-mail est déjà utilisé.'));
            } else {
                $owner = (new User())
                    ->setEmail($email)
                    ->setFirstName($form->get('ownerFirstName')->getData())
                    ->setLastName($form->get('ownerLastName')->getData())
                    ->setAddress($restaurant->getAddress())
                    ->setRoles([User::ROLE_RESTAURATEUR]);
                $owner->setPassword($hasher->hashPassword($owner, $form->get('ownerPassword')->getData()));
                $restaurant->setOwner($owner);

                $em->persist($owner);
                $em->persist($restaurant);
                $em->flush();
                $this->addFlash('success', sprintf('« %s » a rejoint la galaxie', $restaurant->getName()));

                return $this->redirectToRoute('admin_restaurants');
            }
        }

        return $this->render('admin/new.html.twig', ['form' => $form]);
    }
}
