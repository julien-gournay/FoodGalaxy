<?php

namespace App\Ordering\UI\Http;

use App\Ordering\Application\PlaceOrder;
use App\Ordering\Domain\OrderRefused;
use App\Ordering\Domain\Order;
use App\Identity\Domain\User;
use App\Ordering\Domain\OrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

final class OrderController extends AbstractController
{
    /**
     * US-13 : valider la commande. R-03 : il faut un compte client ;
     * un visiteur est envoyé vers la connexion (le panier reste en session).
     */
    #[Route('/commande/valider', name: 'order_validate', methods: ['POST'])]
    public function validate(
        Request $request,
        PlaceOrder $placeOrder,
        #[CurrentUser] User $customer,
    ): Response {
        if (!$this->isCsrfTokenValid('cart', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }

        try {
            $order = $placeOrder($customer, $request->request->getString('note'));
        } catch (OrderRefused $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->redirectToRoute('cart_show');
        }

        return $this->redirectToRoute('order_show', ['id' => $order->getId()]);
    }

    /** US-14 : l'historique du client (R-17). */
    #[Route('/mes-commandes', name: 'order_history')]
    public function history(OrderRepository $orders, #[CurrentUser] User $customer): Response
    {
        return $this->render('order/history.html.twig', ['orders' => $orders->findForCustomer($customer)]);
    }

    #[Route('/mes-commandes/{id}', name: 'order_show', requirements: ['id' => '\d+'])]
    public function show(Order $order, #[CurrentUser] User $customer): Response
    {
        if ($order->getCustomer() !== $customer) { // R-17
            throw $this->createNotFoundException();
        }

        return $this->render('order/show.html.twig', ['order' => $order]);
    }
}
