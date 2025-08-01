<?php

namespace App\Controller;

use App\Entity\Produit;
use App\Entity\CartItem;
use App\Form\CartItemType;
use App\Service\CartService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/panier', name: 'app_cart_')]
class CartController extends AbstractController
{
    #[Route('/', name: 'index')]
    public function index(CartService $cartService): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');
        
        $cart = $cartService->getCart($this->getUser());

        return $this->render('cart/index.html.twig', [
            'cart' => $cart,
            'total' => $cartService->getTotal($cart),
        ]);
    }

    #[Route('/ajouter/{id}', name: 'add', methods: ['POST'])]
    public function add(Produit $produit, Request $request, CartService $cartService): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $submittedToken = $request->request->get('_token');
        if (!$this->isCsrfTokenValid('add_to_cart' . $produit->getId(), $submittedToken)) {
            throw $this->createAccessDeniedException('Token CSRF invalide');
        }

        $quantite = (int) $request->request->get('quantite', 1);
        if ($quantite <= 0) {
            $this->addFlash('error', 'La quantité doit être supérieure à zéro.');
            return $this->redirectToRoute('app_produit_show', ['id' => $produit->getId()]);
        }

        try {
            $cartService->addProduit($this->getUser(), $produit, $quantite);
            $this->addFlash('success', '✅ Produit ajouté au panier');
        } catch (\Exception $e) {
            $this->addFlash('error', '❌ Erreur : ' . $e->getMessage());
        }

        return $this->redirectToRoute('app_produit_show', ['id' => $produit->getId()]);
    }

    #[Route('/modifier/{id}', name: 'update', methods: ['POST'])]
    public function update(CartItem $item, Request $request, CartService $cartService): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $form = $this->createForm(CartItemType::class, $item);
        $form->handleRequest($request);
        
        if ($form->isSubmitted() && $form->isValid()) {
            $cartService->updateQuantite($this->getUser(), $item, $item->getQuantite());
            $this->addFlash('success', 'Quantité mise à jour');
        }

        return $this->redirectToRoute('app_cart_index');
    }

    #[Route('/supprimer/{id}', name: 'remove')]
    public function remove(CartItem $item, CartService $cartService): Response
    {
        $this->denyAccessUnlessGranted('IS_AUTHENTICATED_FULLY');

        $cartService->removeItem($this->getUser(), $item);
        $this->addFlash('success', 'Produit retiré du panier');

        return $this->redirectToRoute('app_cart_index');
    }
}
