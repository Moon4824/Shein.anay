<?php

namespace app\controllers;

use app\models\CategoryModel;
use app\models\ProductModel;
use Flight;
use RuntimeException;

class ProductController
{
    private function notFound(): void
    {
        Flight::halt(404, Flight::view()->fetch('errors/404', [
            'title'  => 'Page introuvable',
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Erreur'],
            ],
        ]));
    }

    private function forbidden(): void
    {
        // halt() envoie le code 403 avec la vue puis s'arrête : un simple
        // response()->status() suivi de render() était écrasé en 200.
        Flight::halt(403, Flight::view()->fetch('errors/403', [
            'title'  => 'Accès refusé',
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Accès refusé'],
            ],
        ]));
    }

    /** GET /products */
    public function index(): void
    {
        $params = $this->listParams();

        render('products/index', $params + [
            'title'      => 'Produits',
            'categories' => CategoryModel::all(),
            'crumbs'     => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Produits'],
            ],
        ]);
    }

    /** GET /api/products : fragment HTML + pagination en JSON (AJAX). */
    public function apiIndex(): void
    {
        $params = $this->listParams();
        $params['categories'] = CategoryModel::all();

        Flight::json([
            'html'  => Flight::view()->fetch('products/list', $params),
            'page'  => $params['page'],
            'pages' => $params['pages'],
            'total' => $params['total'],
        ]);
    }

    private function listParams(): array
    {
        $query = Flight::request()->query;
        $page     = max(1, (int) ($query['page'] ?? 1));
        $sort     = ProductModel::normalizeSort((string) ($query['sort'] ?? 'nom'));
        $dir      = ProductModel::normalizeDir((string) ($query['dir'] ?? 'asc'));
        $cat      = max(0, (int) ($query['cat'] ?? 0));
        $q        = trim((string) ($query['q'] ?? ''));
        $minPrice = trim((string) ($query['min_price'] ?? ''));
        $maxPrice = trim((string) ($query['max_price'] ?? ''));
        $stockLow = (string) ($query['stock'] ?? '') === 'low';

        $total    = ProductModel::count($cat, $q, $minPrice, $maxPrice, $stockLow);
        $pages    = max(1, (int) ceil($total / ProductModel::perPage()));
        $page     = min($page, $pages);
        $products = ProductModel::paginate($page, $sort, $dir, $cat, $q, $minPrice, $maxPrice, $stockLow);

        return [
            'products' => $products,
            'page'     => $page,
            'pages'    => $pages,
            'total'    => $total,
            'sort'     => $sort,
            'dir'      => $dir,
            'cat'      => $cat,
            'q'        => $q,
            'minPrice' => $minPrice,
            'maxPrice' => $maxPrice,
            'stockLow' => $stockLow,
        ];
    }

    /** GET /products/{id} */
    public function show(int $id): void
    {
        if ($id <= 0) { $this->notFound(); return; }

        $product = ProductModel::withCategory($id);
        if ($product === null) { $this->notFound(); return; }

        render('products/show', [
            'title'   => $product['nom'],
            'product' => $product,
            'images'  => ProductModel::imagesOf($id),
            'history' => is_gestionnaire() ? ProductModel::historiquePrix($id) : [],
            'canEdit' => is_gestionnaire(),
            'crumbs'  => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Produits', 'url' => '/products'],
                ['label' => $product['nom']],
            ],
        ]);
    }

    /** GET /products/create */
    public function create(): void
    {
        render('products/form', [
            'title'      => 'Nouveau produit',
            'product'    => null,
            'images'     => [],
            'categories' => CategoryModel::all(),
            'errors'     => [],
            'action'     => '/products',
            'crumbs'     => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Produits', 'url' => '/products'],
                ['label' => 'Nouveau produit'],
            ],
        ]);
    }

    /** POST /products */
    public function store(): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé. Aucune création supplémentaire.');
            Flight::redirect('/products');
            return;
        }

        [$data, $errors] = $this->validate($_POST, $_FILES);

        if ($errors !== []) {
            set_old('product', $data);
            set_flash('error', 'Corrigez les champs indiqués.');
            render('products/form', [
                'title'      => 'Nouveau produit',
                'product'    => null,
                'images'     => array_map(static fn ($lien) => ['lien' => $lien], $data['images']),
                'categories' => CategoryModel::all(),
                'errors'     => $errors,
                'action'     => '/products',
                'crumbs'     => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Produits', 'url' => '/products'],
                    ['label' => 'Nouveau produit'],
                ],
            ]);
            return;
        }

        $id = ProductModel::create($data);
        $this->saveImages($id, $data['images']);

        clear_old('product');
        set_flash('success', 'Produit créé.');
        Flight::redirect('/products/' . $id);
    }

    /** GET /products/{id}/edit */
    public function edit(int $id): void
    {
        $product = $id > 0 ? ProductModel::withCategory($id) : null;
        if ($product === null) { $this->notFound(); return; }

        render('products/form', [
            'title'      => 'Modifier le produit',
            'product'    => $product,
            'images'     => ProductModel::imagesOf($id),
            'categories' => CategoryModel::all(),
            'errors'     => [],
            'action'     => '/products/' . $id,
            'crumbs'     => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Produits', 'url' => '/products'],
                ['label' => $product['nom'], 'url' => '/products/' . (int) $product['id']],
                ['label' => 'Modifier'],
            ],
        ]);
    }

    /** POST /products/{id} */
    public function update(int $id): void
    {
        if ($id <= 0 || ProductModel::find($id) === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé. Aucune modification supplémentaire.');
            Flight::redirect('/products/' . $id);
            return;
        }

        [$data, $errors] = $this->validate($_POST, $_FILES);

        if ($errors !== []) {
            set_old('product', $data);
            set_flash('error', 'Corrigez les champs indiqués.');
            $product = ProductModel::withCategory($id);
            render('products/form', [
                'title'      => 'Modifier le produit',
                'product'    => $product,
                'images'     => array_map(static fn ($lien) => ['lien' => $lien], $data['images']),
                'categories' => CategoryModel::all(),
                'errors'     => $errors,
                'action'     => '/products/' . $id,
                'crumbs'     => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Produits', 'url' => '/products'],
                    ['label' => $product['nom'] ?? 'Produit', 'url' => '/products/' . $id],
                    ['label' => 'Modifier'],
                ],
            ]);
            return;
        }

        ProductModel::update($id, $data);
        $this->saveImages($id, $data['images']);

        clear_old('product');
        set_flash('success', 'Produit modifié.');
        Flight::redirect('/products/' . $id);
    }

    /** GET /products/{id}/delete : confirmation */
    public function delete(int $id): void
    {
        $product = $id > 0 ? ProductModel::withCategory($id) : null;
        if ($product === null) { $this->notFound(); return; }

        render('products/delete', [
            'title'   => 'Supprimer le produit',
            'product' => $product,
            'crumbs'  => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Produits', 'url' => '/products'],
                ['label' => $product['nom'], 'url' => '/products/' . (int) $product['id']],
                ['label' => 'Supprimer'],
            ],
        ]);
    }

    /** POST /products/{id}/delete : suppression logique */
    public function destroy(int $id): void
    {
        $product = $id > 0 ? ProductModel::find($id) : null;
        if ($product === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Suppression déjà effectuée. Aucune action supplémentaire.');
            Flight::redirect('/products');
            return;
        }

        ProductModel::softDelete($id);
        audit_log('product_soft_deleted', null, 'product', $id, [
            'produit' => (string) $product['nom'],
        ]);
        set_flash('success', 'Produit supprimé (il reste dans l’historique).');
        Flight::redirect('/products');
    }

    /** POST /products/{id}/restore */
    public function restore(int $id): void
    {
        $product = $id > 0 ? ProductModel::find($id, true) : null;
        if ($product === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée.');
            Flight::redirect('/products');
            return;
        }

        ProductModel::restore($id);
        audit_log('product_restored', null, 'product', $id, [
            'produit' => (string) $product['nom'],
        ]);
        set_flash('success', 'Produit restauré.');
        Flight::redirect('/products');
    }

    /** GET /products/trash : corbeille des produits. */
    public function trash(): void
    {
        render('products/trash', [
            'title'    => 'Corbeille des produits',
            'products' => ProductModel::trashed(),
            'crumbs'   => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Produits', 'url' => '/products'],
                ['label' => 'Corbeille'],
            ],
        ]);
    }

    /** GET /products/{id}/delete-permanent : confirmation (admin). */
    public function deletePermanentForm(int $id): void
    {
        if (!is_admin()) { $this->forbidden(); return; }
        $product = $id > 0 ? ProductModel::find($id, true) : null;
        if ($product === null) { $this->notFound(); return; }

        render('products/delete-permanent', [
            'title'   => 'Supprimer définitivement le produit',
            'product' => $product,
            'crumbs'  => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Produits', 'url' => '/products'],
                ['label' => 'Corbeille', 'url' => '/products/trash'],
                ['label' => 'Suppression définitive'],
            ],
        ]);
    }

    /** POST /products/{id}/delete-permanent (admin). */
    public function deletePermanent(int $id): void
    {
        if (!is_admin()) { $this->forbidden(); return; }
        $product = $id > 0 ? ProductModel::find($id, true) : null;
        if ($product === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée.');
            Flight::redirect('/products/trash');
            return;
        }

        try {
            ProductModel::deletePermanently($id);
            audit_log('product_deleted', null, 'product', $id, [
                'produit' => (string) $product['nom'],
            ]);
            set_flash('success', 'Produit supprimé définitivement.');
        } catch (RuntimeException $error) {
            set_flash('error', $error->getMessage());
        }
        Flight::redirect('/products/trash');
    }

    /** Validation serveur + gestion des images uploadées. */
    private function validate(array $post, array $files = []): array
    {
        $data = [
            'nom'          => input('nom'),
            'prix_unit'    => input('prix_unit'),
            'stock'        => input('stock'),
            'seuil_alerte' => input('seuil_alerte'),
            'description'  => input('description'),
            'categorie_id' => input('categorie_id'),
            'images'       => [],
        ];
        $errors = [];

        if (mb_strlen($data['nom']) < 2 || mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom doit faire entre 2 et 100 caractères.';
        }
        if (!is_numeric($data['prix_unit']) || (float) $data['prix_unit'] < 0) {
            $errors['prix_unit'] = 'Le prix doit être un nombre positif ou nul.';
        }
        if (ctype_digit((string) $data['stock']) === false || (int) $data['stock'] < 0) {
            $errors['stock'] = 'Le stock doit être un entier positif ou nul.';
        }
        if (ctype_digit((string) $data['seuil_alerte']) === false || (int) $data['seuil_alerte'] < 0) {
            $errors['seuil_alerte'] = 'Le seuil d\'alerte doit être un entier positif ou nul.';
        }
        if (CategoryModel::find((int) $data['categorie_id']) === null) {
            $errors['categorie_id'] = 'Choisissez une catégorie existante.';
        }

        $remove = array_map('strval', (array) ($post['remove_images'] ?? []));
        $existing = [];
        foreach ((array) ($post['existing_images'] ?? []) as $lien) {
            $lien = trim((string) $lien);
            if ($lien === '' || in_array($lien, $remove, true)) {
                continue;
            }
            if (preg_match('#^/assets/images/products/[A-Za-z0-9._-]+$#', $lien) === 1) {
                $existing[] = $lien;
            }
        }

        $uploaded = [];
        foreach ($this->normalizeFiles($files['new_images'] ?? null) as $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            [$url, $err] = store_product_image($file);
            if ($err !== '') {
                $errors['images'] = $err;
                continue;
            }
            if ($url !== '') {
                $uploaded[] = $url;
            }
        }

        $data['images'] = array_values(array_merge($existing, $uploaded));

        return [$data, $errors];
    }

    private function normalizeFiles(mixed $files): array
    {
        if (!is_array($files) || !isset($files['name'])) {
            return [];
        }
        if (!is_array($files['name'])) {
            return [$files];
        }
        $normalized = [];
        foreach ($files['name'] as $i => $name) {
            $normalized[] = [
                'name'     => $name,
                'type'     => $files['type'][$i] ?? '',
                'tmp_name' => $files['tmp_name'][$i] ?? '',
                'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $files['size'][$i] ?? 0,
            ];
        }
        return $normalized;
    }

    /** Remplace les images du produit par celles envoyées dans le formulaire. */
    private function saveImages(int $productId, array $images): void
    {
        $db = Flight::db();
        $db->runQuery('DELETE FROM image_produit WHERE product_id = :id', ['id' => $productId]);

        $rang = 1;
        foreach ($images as $lien) {
            $db->runQuery(
                'INSERT INTO image_produit (product_id, lien, rang) VALUES (:id, :lien, :rang)',
                ['id' => $productId, 'lien' => $lien, 'rang' => $rang++]
            );
        }
    }
}
