<?php

namespace App\Controller;

use App\Entity\Order;
use App\Entity\OrderItem;
use App\Service\CartService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/commande', name: 'app_order_')]
class OrderController extends AbstractController
{
    #[Route('/validation', name: 'checkout')]
    public function checkout(CartService $cartService, EntityManagerInterface $em): Response
    {
        $user = $this->getUser();
        $cart = $cartService->getCart($user);
        
        if ($cart->getItems()->isEmpty()) {
            return $this->redirectToRoute('app_cart_index');
        }
        
        // Créer la commande
        $order = new Order();
        $order->setUser($user);
        $order->setStatus('pending');
        
        // Ajouter les articles
        foreach ($cart->getItems() as $cartItem) {
            $orderItem = new OrderItem();
            $orderItem->setProduit($cartItem->getProduit());
            $orderItem->setQuantite($cartItem->getQuantite());
            $orderItem->setOrder($order);
            
            $em->persist($orderItem);
            $order->addItem($orderItem);
        }
        
        $em->persist($order);
        $em->flush();
        
        // Vider le panier
        $cartService->clearCart($user);
        
        return $this->render('order/confirmation.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/historique', name: 'history')]
    public function history(): Response
    {
        $user = $this->getUser();
        
        return $this->render('order/history.html.twig', [
            'orders' => $user->getOrders(),
        ]);
    }

    #[Route('/{id}', name: 'show')]
    public function show(Order $order): Response
    {
        if ($order->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }
        
        return $this->render('order/show.html.twig', [
            'order' => $order,
        ]);
    }

    #[Route('/supprimer/{id}', name: 'delete', methods: ['POST'])]
public function delete(Order $order, EntityManagerInterface $em): Response
{
    // Vérifier que l'utilisateur est bien le propriétaire de la commande
    if ($order->getUser() !== $this->getUser()) {
        throw $this->createAccessDeniedException();
    }

    // Supprimer la commande
    $em->remove($order);
    $em->flush();

    // Rediriger vers l'historique avec un message flash
    $this->addFlash('success', 'Commande supprimée avec succès.');

    return $this->redirectToRoute('app_order_history');
}

}
