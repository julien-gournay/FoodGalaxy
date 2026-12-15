<?php

namespace App\Controller;

use App\Entity\Product;
use App\Entity\Restaurant;
use App\Entity\User;
use App\Form\MinimumOrderType;
use App\Form\ProductType;
use App\Repository\OrderRepository;
use App\Service\RestaurantStats;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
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
    private const DAYS = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];

    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%kernel.project_dir%/public/img/uploads')] private readonly string $uploadDir,
    ) {
    }

    /** Tableau de bord : activité du jour et de la semaine, plats les plus vendus, dernières commandes. */
    #[Route('', name: 'pro_dashboard')]
    public function dashboard(OrderRepository $orders, RestaurantStats $stats, #[CurrentUser] User $user): Response
    {
        $restaurant = $this->restaurantOf($user);
        $all = $orders->findForRestaurant($restaurant);
        $now = new \DateTimeImmutable();

        return $this->render('pro/dashboard.html.twig', [
            'restaurant' => $restaurant,
            'stats' => $stats->compute($all, $now),
            'latest' => array_slice($all, 0, 5),
            'now' => $now,
            'slot' => $restaurant->currentSlot($now),
        ]);
    }

    /** US-04 : interrupteur ouvert / fermé. */
    #[Route('/ouverture', name: 'pro_toggle_open', methods: ['POST'])]
    public function toggleOpen(Request $request, #[CurrentUser] User $user): Response
    {
        $this->checkCsrf($request);
        $restaurant = $this->restaurantOf($user);
        $restaurant->setOpen(!$restaurant->isOpen());
        $this->em->flush();
        $this->addFlash('success', $restaurant->isOpen() ? 'Restaurant ouvert aux commandes' : 'Restaurant fermé : plus de commandes');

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
                $restaurant->setImage($this->storePhoto($photo));
            }
            $this->em->flush();
            $this->addFlash('success', 'Réglages enregistrés');

            return $this->redirectToRoute('pro_settings');
        }

        return $this->render('pro/settings.html.twig', ['restaurant' => $restaurant, 'form' => $form]);
    }

    /** Horaires d'ouverture : jusqu'à deux créneaux par jour (midi / soir). */
    #[Route('/horaires', name: 'pro_hours')]
    public function hours(Request $request, #[CurrentUser] User $user): Response
    {
        $restaurant = $this->restaurantOf($user);
        $errors = [];

        if ($request->isMethod('POST')) {
            $this->checkCsrf($request);
            $slots = [];
            $input = $request->request->all('hours');
            foreach (self::DAYS as $day => $label) {
                foreach ([0, 1] as $i) {
                    $opens = trim((string) ($input[$day][$i]['opens'] ?? ''));
                    $closes = trim((string) ($input[$day][$i]['closes'] ?? ''));
                    if ($opens === '' && $closes === '') {
                        continue;
                    }
                    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $opens) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $closes)) {
                        $errors[$day] = "$label : indique une heure d'ouverture et de fermeture valides.";
                    } elseif ($closes <= $opens) {
                        $errors[$day] = "$label : la fermeture doit être après l'ouverture.";
                    } else {
                        $slots[$day][] = ['day' => $day, 'opens' => $opens, 'closes' => $closes];
                    }
                }
                if (isset($slots[$day]) && count($slots[$day]) === 2) {
                    usort($slots[$day], fn ($a, $b) => $a['opens'] <=> $b['opens']);
                    if ($slots[$day][0]['closes'] > $slots[$day][1]['opens']) {
                        $errors[$day] = "$label : les deux créneaux se chevauchent.";
                    }
                }
            }
            if (!$errors) {
                $restaurant->setSchedule($slots ? array_merge(...array_values($slots)) : []);
                $this->em->flush();
                $this->addFlash('success', $slots ? 'Horaires enregistrés' : 'Horaires supprimés : seul l’interrupteur ouvert/fermé compte');

                return $this->redirectToRoute('pro_hours');
            }
            $this->addFlash('error', 'Certains horaires sont invalides.');
        }

        $rows = [];
        foreach ($restaurant->getHoursByDay() as $day => $slots) {
            $rows[$day] = ['label' => self::DAYS[$day], 'slots' => array_pad($slots, 2, null)];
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
    public function toggleAvailability(Request $request, Product $product, #[CurrentUser] User $user): Response
    {
        $this->checkCsrf($request);
        $this->assertOwns($user, $product);
        $product->setAvailable(!$product->isAvailable());
        $this->em->flush();

        return $this->redirectToRoute('pro_products');
    }

    private function editProduct(Request $request, Product $product, string $message): Response
    {
        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($photo = $form->get('photo')->getData()) {
                $product->setImage($this->storePhoto($photo));
            }
            $this->em->persist($product);
            $this->em->flush();
            $this->addFlash('success', $message);

            return $this->redirectToRoute('pro_products');
        }

        return $this->render('pro/product_form.html.twig', ['form' => $form, 'product' => $product]);
    }

    private function storePhoto(UploadedFile $photo): string
    {
        $name = bin2hex(random_bytes(10)) . '.' . $photo->guessExtension();
        $photo->move($this->uploadDir, $name);

        return 'uploads/' . $name;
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
