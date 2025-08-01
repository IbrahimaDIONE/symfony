<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use App\Entity\Cart;
use App\Entity\CartItem;
use App\Repository\UserRepository;
use App\Repository\ProduitRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class CartTestController extends AbstractController
{
   #[Route('/cart/test', name: 'app_cart_test')]
#[IsGranted('ROLE_USER')]
public function index(EntityManagerInterface $em): Response
{
    $user = $this->getUser();
    $cart = $em->getRepository(Cart::class)->findOneBy(['user' => $user]);

    if (!$cart) {
        $this->addFlash('info', 'Votre panier est vide.');
        return $this->render('cart_test/index.html.twig', [
            'cart' => ['items' => []]
        ]);
    }

    return $this->render('cart_test/index.html.twig', [
        'cart' => $cart,
    ]);
}

  #[Route('/ajouter-au-panier/{id}', name: 'debug_ajout', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function debugAjout(
    int $id,
    EntityManagerInterface $em,
    ProduitRepository $produitRepo,
    Request $request
): Response {
    $user = $this->getUser();
    if (!$user) {
        return new Response('❌ Utilisateur non connecté');
    }

    $produit = $produitRepo->find($id);
    if (!$produit) {
        return new Response('❌ Produit introuvable');
    }

    $submittedToken = $request->request->get('_token');
    if (!$this->isCsrfTokenValid('add_to_cart' . $produit->getId(), $submittedToken)) {
        throw $this->createAccessDeniedException('Token CSRF invalide');
    }

    // Récupérer la quantité (par défaut 1 si non spécifié ou invalide)
    $quantite = max(1, (int) $request->request->get('quantite', 1));

    $cart = $em->getRepository(Cart::class)->findOneBy(['user' => $user]);
    if (!$cart) {
        $cart = new Cart();
        $cart->setUser($user);
        $em->persist($cart);
    }

    $existingItem = null;
    foreach ($cart->getItems() as $item) {
        if ($item->getProduit()->getId() === $produit->getId()) {
            $existingItem = $item;
            break;
        }
    }

    if ($existingItem) {
        $existingItem->setQuantite($existingItem->getQuantite() + $quantite);
    } else {
        $item = new CartItem();
        $item->setProduit($produit);
        $item->setQuantite($quantite);
        $item->setCart($cart);
        $em->persist($item);
    }

    try {
        $em->flush();
        $this->addFlash('success', "✅ $quantite produit(s) ajouté(s) au panier !");
    } catch (\Exception $e) {
        $this->addFlash('danger', '❌ Erreur : ' . $e->getMessage());
    }

    return $this->redirectToRoute('app_cart_test');
}


#[Route('/supprimer-du-panier/{id}', name: 'debug_supprimer', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function supprimerDuPanier(
    int $id,
    EntityManagerInterface $em,
    ProduitRepository $produitRepo,
    Request $request
): Response {
    $user = $this->getUser();
    if (!$user) {
        return new Response('❌ Utilisateur non connecté');
    }

    $produit = $produitRepo->find($id);
    if (!$produit) {
        return new Response('❌ Produit introuvable');
    }

    $submittedToken = $request->request->get('_token');
    if (!$this->isCsrfTokenValid('remove_from_cart' . $produit->getId(), $submittedToken)) {
        throw $this->createAccessDeniedException('Token CSRF invalide');
    }

    // Quantité à retirer, par défaut 1
    $quantite = max(1, (int) $request->request->get('quantite', 1));

    $cart = $em->getRepository(Cart::class)->findOneBy(['user' => $user]);
    if (!$cart) {
        $this->addFlash('danger', '❌ Panier introuvable');
        return $this->redirectToRoute('app_cart_test');
    }

    $itemToModify = null;
    foreach ($cart->getItems() as $item) {
        if ($item->getProduit()->getId() === $produit->getId()) {
            $itemToModify = $item;
            break;
        }
    }

    if ($itemToModify) {
        $nouvelleQuantite = $itemToModify->getQuantite() - $quantite;

        if ($nouvelleQuantite > 0) {
            $itemToModify->setQuantite($nouvelleQuantite);
            $em->flush();
            $this->addFlash('success', "✅ $quantite produit(s) retiré(s) du panier !");
        } else {
            // Si quantité ≤ 0 on supprime l'item complètement
            $cart->removeItem($itemToModify);
            $em->remove($itemToModify);
            $em->flush();
            $this->addFlash('success', '✅ Produit supprimé complètement du panier !');
        }
    } else {
        $this->addFlash('warning', 'ℹ️ Ce produit n’était pas dans votre panier.');
    }

    return $this->redirectToRoute('app_cart_test');
}

#[Route('/modifier-quantite-panier/{id}', name: 'debug_modifier_quantite', methods: ['POST'])]
#[IsGranted('ROLE_USER')]
public function modifierQuantite(
    int $id,
    EntityManagerInterface $em,
    ProduitRepository $produitRepo,
    Request $request
): Response {
    $user = $this->getUser();
    if (!$user) {
        return new Response('❌ Utilisateur non connecté');
    }

    $produit = $produitRepo->find($id);
    if (!$produit) {
        return new Response('❌ Produit introuvable');
    }

    $submittedToken = $request->request->get('_token');
    if (!$this->isCsrfTokenValid('update_cart_quantity' . $produit->getId(), $submittedToken)) {
        throw $this->createAccessDeniedException('Token CSRF invalide');
    }

    $nouvelleQuantite = (int) $request->request->get('quantite', 1);
    if ($nouvelleQuantite < 1) {
        $this->addFlash('warning', 'La quantité doit être au moins 1.');
        return $this->redirectToRoute('app_cart_test');
    }

    $cart = $em->getRepository(Cart::class)->findOneBy(['user' => $user]);
    if (!$cart) {
        $this->addFlash('danger', '❌ Panier introuvable');
        return $this->redirectToRoute('app_cart_test');
    }

    $itemToUpdate = null;
    foreach ($cart->getItems() as $item) {
        if ($item->getProduit()->getId() === $produit->getId()) {
            $itemToUpdate = $item;
            break;
        }
    }

    if ($itemToUpdate) {
        $itemToUpdate->setQuantite($nouvelleQuantite);
        $em->flush();
        $this->addFlash('success', "✅ Quantité mise à jour à $nouvelleQuantite !");
    } else {
        $this->addFlash('warning', 'ℹ️ Ce produit n’est pas encore dans le panier.');
    }

    return $this->redirectToRoute('app_cart_test');
}



}
