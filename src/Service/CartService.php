<?php

namespace App\Service;

use App\Entity\Cart;
use App\Entity\CartItem;
use App\Entity\Produit;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class CartService
{
    public function __construct(
        private EntityManagerInterface $em
    ) {}

    /**
     * Récupère ou crée le panier de l'utilisateur
     */
    public function getCart(User $user): Cart
    {
        $cart = $user->getCart();

        if (!$cart) {
            $cart = new Cart();
            $cart->setUser($user);
            $this->em->persist($cart);
            $this->em->flush();
        }

        return $cart;
    }

    /**
     * Ajoute un produit au panier
     */
    public function addProduit(User $user, Produit $produit, int $quantite = 1): void
    {
        $this->checkAndAdjustStock($produit, $quantite);

        $cart = $this->getCart($user);

        foreach ($cart->getItems() as $item) {
            if ($item->getProduit()->getId() === $produit->getId()) {
                // Si déjà présent, on incrémente la quantité
                $item->setQuantite($item->getQuantite() + $quantite);
                $this->em->flush();
                return;
            }
        }

        // Sinon on ajoute un nouvel item
        $item = new CartItem();
        $item->setProduit($produit)
             ->setQuantite($quantite)
             ->setCart($cart);

        $this->em->persist($item);
        $this->em->flush();
    }

    /**
     * Vérifie que la quantité demandée est disponible en stock
     */
    private function checkAndAdjustStock(Produit $produit, int $requestedQuantite): void
    {
        if ($produit->getStock() < $requestedQuantite) {
            throw new \Exception('Quantité demandée non disponible en stock');
        }

        // Décrémenter le stock (optionnel)
        // $produit->setStock($produit->getStock() - $requestedQuantite);
        // $this->em->flush();
    }

    /**
     * Met à jour la quantité d’un produit dans le panier
     */
    public function updateQuantite(User $user, CartItem $item, int $quantite): void
    {
        if ($item->getCart()->getUser() !== $user) {
            throw new \Exception('Accès non autorisé à cet article du panier');
        }

        if ($quantite <= 0) {
            $this->removeItem($user, $item);
            return;
        }

        $this->checkAndAdjustStock($item->getProduit(), $quantite);
        $item->setQuantite($quantite);
        $this->em->flush();
    }

    /**
     * Supprime un article du panier
     */
    public function removeItem(User $user, CartItem $item): void
    {
        if ($item->getCart()->getUser() !== $user) {
            throw new \Exception('Accès non autorisé à cet article du panier');
        }

        $this->em->remove($item);
        $this->em->flush();
    }

    /**
     * Vide complètement le panier
     */
    public function clearCart(User $user): void
    {
        $cart = $this->getCart($user);

        foreach ($cart->getItems() as $item) {
            $this->em->remove($item);
        }

        $this->em->flush();
    }

    /**
     * Calcule le total du panier
     */
    public function getTotal(Cart $cart): float
    {
        $total = 0;

        foreach ($cart->getItems() as $item) {
            $total += $item->getProduit()->getPrix() * $item->getQuantite();
        }

        return $total;
    }
}
