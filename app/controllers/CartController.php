<?php

namespace app\controllers;

use app\models\Cart;
use Flight;

class CartController
{
    /** GET /cart */
    public function index(): void
    {
        render('cart/index', [
            'title'  => 'Mon panier',
            'items'  => Cart::items(),
            'total'  => Cart::total(),
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Mon panier'],
            ],
        ]);
    }

    /** POST /cart/add/{id} */
    public function add(int $id): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Panier : action déjà effectuée.');
            Flight::redirect('/products/' . $id);
            return;
        }

        $qty   = max(1, (int) ($_POST['qte'] ?? 1));
        $error = Cart::add($id, $qty);

        set_flash(
            $error === '' ? 'success' : 'error',
            $error === '' ? 'Produit ajouté au panier.' : $error
        );
        Flight::redirect('/products/' . $id);
    }

    /** POST /cart/update/{id} */
    public function update(int $id): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Panier : action déjà effectuée.');
            Flight::redirect('/cart');
            return;
        }

        $error = Cart::setQty($id, (int) ($_POST['qte'] ?? 0));
        set_flash($error === '' ? 'success' : 'error', $error === '' ? 'Quantité mise à jour.' : $error);
        Flight::redirect('/cart');
    }

    /** POST /cart/remove/{id} */
    public function remove(int $id): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Panier : action déjà effectuée.');
            Flight::redirect('/cart');
            return;
        }

        Cart::remove($id);
        set_flash('success', 'Produit retiré du panier.');
        Flight::redirect('/cart');
    }
}
