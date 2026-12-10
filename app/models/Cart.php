<?php

namespace app\models;

/** Panier stocké dans la session : product_id => quantité. */
class Cart
{
    /** Lignes enrichies (produit actif, prix et total de ligne). */
    public static function items(): array
    {
        $items = [];

        foreach ($_SESSION['cart'] ?? [] as $productId => $qty) {
            $product = ProductModel::find((int) $productId);
            if ($product === null || (int) $qty <= 0) {
                continue; // produit supprimé logiquement : on ignore la ligne
            }

            $items[] = [
                'id'        => (int) $productId,
                'nom'       => $product['nom'],
                'prix_unit' => (float) $product['prix_unit'],
                'stock'     => (int) $product['stock'],
                'qte'       => (int) $qty,
                'total'     => (float) $product['prix_unit'] * (int) $qty,
            ];
        }

        return $items;
    }

    /** Ajoute une quantité. Retourne '' ou un message d'erreur. */
    public static function add(int $productId, int $qty): string
    {
        $product = ProductModel::find($productId);
        if ($product === null) {
            return 'Ce produit n’est plus disponible.';
        }
        if ($qty <= 0) {
            return 'La quantité doit être supérieure à zéro.';
        }

        $current = (int) ($_SESSION['cart'][$productId] ?? 0);
        $stock   = (int) $product['stock'];

        if ($current + $qty > $stock) {
            return 'Stock insuffisant pour ' . $product['nom'] . ' (' . $stock . ' disponible(s)).';
        }

        $_SESSION['cart'][$productId] = $current + $qty;

        return '';
    }

    /** Remplace la quantité ; 0 ou moins supprime la ligne. */
    public static function setQty(int $productId, int $qty): string
    {
        if ($qty <= 0) {
            self::remove($productId);
            return '';
        }

        $product = ProductModel::find($productId);
        if ($product === null) {
            self::remove($productId);
            return 'Ce produit n’est plus disponible.';
        }
        if ($qty > (int) $product['stock']) {
            return 'Stock insuffisant pour ' . $product['nom'] . ' (' . (int) $product['stock'] . ' disponible(s)).';
        }

        $_SESSION['cart'][$productId] = $qty;

        return '';
    }

    public static function remove(int $productId): void
    {
        unset($_SESSION['cart'][$productId]);
    }

    public static function clear(): void
    {
        unset($_SESSION['cart']);
    }

    public static function total(): float
    {
        $total = 0.0;
        foreach (self::items() as $item) {
            $total += $item['total'];
        }
        return $total;
    }

    public static function count(): int
    {
        return count(self::items());
    }
}
