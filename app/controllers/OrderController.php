<?php

namespace app\controllers;

use app\models\Cart;
use app\models\OrderModel;
use app\models\ProductModel;
use app\models\UserModel;
use Flight;
use RuntimeException;

class OrderController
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

    /** GET /orders */
    public function index(): void
    {
        $params = $this->listParams();

        render('orders/index', $params + [
            'title'    => 'Commandes',
            'statuses' => OrderModel::statuses(),
            'crumbs'   => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Commandes'],
            ],
        ]);
    }

    /** GET /api/orders : fragment HTML + pagination en JSON (AJAX). */
    public function apiIndex(): void
    {
        $params = $this->listParams();

        Flight::json([
            'html'  => Flight::view()->fetch('orders/list', $params),
            'page'  => $params['page'],
            'pages' => $params['pages'],
            'total' => $params['total'],
        ]);
    }

    private function listParams(): array
    {
        $query = Flight::request()->query;
        $page   = max(1, (int) ($query['page'] ?? 1));
        $sort   = OrderModel::normalizeSort((string) ($query['sort'] ?? 'date'));
        $dir    = OrderModel::normalizeDir((string) ($query['dir'] ?? 'desc'));
        $q      = trim((string) ($query['q'] ?? ''));
        $status = trim((string) ($query['statut'] ?? ''));
        $from   = trim((string) ($query['from'] ?? ''));
        $to     = trim((string) ($query['to'] ?? ''));
        $userId = (int) $_SESSION['user']['id'];
        $all    = is_gestionnaire();

        $total  = OrderModel::count($q, $status, $from, $to, $userId, $all);
        $pages  = max(1, (int) ceil($total / OrderModel::perPage()));
        $page   = min($page, $pages);
        $orders = OrderModel::paginate($page, $sort, $dir, $q, $status, $from, $to, $userId, $all);

        return [
            'orders' => $orders,
            'page'   => $page,
            'pages'  => $pages,
            'total'  => $total,
            'sort'   => $sort,
            'dir'    => $dir,
            'q'      => $q,
            'statut' => $status,
            'from'   => $from,
            'to'     => $to,
        ];
    }

    /** GET /orders/{id} */
    public function show(int $id): void
    {
        $order = $id > 0 ? OrderModel::withClient($id) : null;
        if ($order === null) { $this->notFound(); return; }

        if (!is_gestionnaire() && (int) $order['client_id'] !== (int) $_SESSION['user']['id']) {
            $this->forbidden();
        }

        render('orders/show', [
            'title'     => 'Commande #' . $id,
            'order'     => $order,
            'lines'     => OrderModel::lines($id),
            'history'   => OrderModel::history($id),
            'total'     => OrderModel::total($id),
            'canManage' => is_gestionnaire(),
            'canModify' => OrderModel::canModify($id, (int) $_SESSION['user']['id'], is_gestionnaire()),
            'crumbs'    => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Commandes', 'url' => '/orders'],
                ['label' => 'Commande #' . $id],
            ],
        ]);
    }

    /** GET /orders/create */
    public function create(): void
    {
        $lines = [];
        foreach (Cart::items() as $item) {
            $lines[] = ['product_id' => $item['id'], 'qte' => $item['qte']];
        }

        $clientId = (int) $_SESSION['user']['id'];
        if (is_gestionnaire() && (int) (Flight::request()->query['client_id'] ?? 0) > 0) {
            $candidate = (int) Flight::request()->query['client_id'];
            if (UserModel::find($candidate) !== null) {
                $clientId = $candidate;
            }
        }

        $this->renderForm($lines, $clientId, []);
    }

    /** GET /orders/{id}/edit : uniquement tant que la commande est un brouillon */
    public function edit(int $id): void
    {
        $order = $id > 0 ? OrderModel::withClient($id) : null;
        if ($order === null) { $this->notFound(); return; }
        if (!OrderModel::canModify($id, (int) $_SESSION['user']['id'], is_gestionnaire())) {
            $this->forbidden();
        }

        $lines = [];
        foreach (OrderModel::lines($id) as $line) {
            $lines[] = ['product_id' => (int) $line['product_id'], 'qte' => (int) $line['qte']];
        }

        $this->renderForm($lines, (int) $order['client_id'], [], '/orders/' . $id, 'Modifier la commande', true);
    }

    /** POST /orders */
    public function store(): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé. Aucune commande supplémentaire.');
            Flight::redirect('/orders');
            return;
        }

        $clientId = (int) $_SESSION['user']['id'];
        if (is_gestionnaire()) {
            $clientId = (int) input('client_id');
        }

        $lines = $this->parseLines();
        if ($lines === []) {
            $lines = $this->cartLines();
        }

        $errors = $this->formErrors(OrderModel::valider([
            'client_id' => $clientId,
            'lines'     => $lines,
        ]));

        if ($errors !== []) {
            $this->renderForm($lines, $clientId, $errors);
            return;
        }

        [$error, $orderId] = OrderModel::create($clientId, $lines, (int) $_SESSION['user']['id']);
        if ($error !== '') {
            $errors['lines'] = $error;
            $this->renderForm($lines, $clientId, $errors);
            return;
        }

        Cart::clear();
        set_flash('success', 'Commande créée.');
        Flight::redirect('/orders/' . $orderId);
    }

    /** POST /orders/{id} : modification des lignes d'un brouillon */
    public function update(int $id): void
    {
        $order = $id > 0 ? OrderModel::withClient($id) : null;
        if ($order === null) { $this->notFound(); return; }
        if (!OrderModel::canModify($id, (int) $_SESSION['user']['id'], is_gestionnaire())) {
            $this->forbidden();
        }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé.');
            Flight::redirect('/orders/' . $id);
            return;
        }

        $lines = $this->parseLines();
        $errors = $this->formErrors(OrderModel::valider([
            'client_id' => (int) $order['client_id'],
            'lines'     => $lines,
        ]));
        if ($errors !== []) {
            set_flash('error', implode(' ', $errors));
            Flight::redirect('/orders/' . $id);
            return;
        }

        $error = OrderModel::updateLines($id, $lines);
        if ($error !== '') {
            set_flash('error', $error);
        } else {
            set_flash('success', 'Lignes de la commande mises à jour.');
        }
        Flight::redirect('/orders/' . $id);
    }

    /** POST /orders/{id}/status : gestionnaire/admin */
    public function changeStatus(int $id): void
    {
        if (!is_gestionnaire()) { $this->forbidden(); }
        $order = $id > 0 ? OrderModel::withClient($id) : null;
        if ($order === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée.');
            Flight::redirect('/orders/' . $id);
            return;
        }

        $status = input('status');
        $error = OrderModel::changeStatus(
            $id,
            $status,
            input('commentaire'),
            (int) $_SESSION['user']['id']
        );

        set_flash($error === '' ? 'success' : 'error', $error === '' ? 'Statut mis à jour.' : $error);
        Flight::redirect('/orders/' . $id);
    }

    /** POST /orders/{id}/cancel : propriétaire (brouillon) ou gestionnaire */
    public function cancel(int $id): void
    {
        $order = $id > 0 ? OrderModel::withClient($id) : null;
        if ($order === null) { $this->notFound(); return; }

        $owner = (int) $order['client_id'] === (int) $_SESSION['user']['id'];
        $draft = OrderModel::currentStatus($id) === 'draft';
        if (!is_gestionnaire() && !($owner && $draft)) {
            $this->forbidden();
        }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée.');
            Flight::redirect('/orders/' . $id);
            return;
        }

        $error = OrderModel::changeStatus(
            $id,
            'cancelled',
            input('commentaire', 'Commande annulée.'),
            (int) $_SESSION['user']['id']
        );

        set_flash($error === '' ? 'success' : 'error', $error === '' ? 'Commande annulée.' : $error);
        Flight::redirect('/orders/' . $id);
    }

    /** GET /orders/{id}/delete : confirmation de la suppression logique. */
    public function deleteForm(int $id): void
    {
        $order = $id > 0 ? OrderModel::withClient($id) : null;
        if ($order === null) { $this->notFound(); return; }
        if (!is_gestionnaire() && (int) $order['client_id'] !== (int) $_SESSION['user']['id']) {
            $this->forbidden();
        }

        render('orders/delete', [
            'title'  => 'Supprimer la commande',
            'order'  => $order,
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Commandes', 'url' => '/orders'],
                ['label' => 'Commande #' . $id, 'url' => '/orders/' . $id],
                ['label' => 'Supprimer'],
            ],
        ]);
    }

    /** POST /orders/{id}/delete : suppression logique. */
    public function destroy(int $id): void
    {
        $order = $id > 0 ? OrderModel::withClient($id) : null;
        if ($order === null) { $this->notFound(); return; }
        if (!is_gestionnaire() && (int) $order['client_id'] !== (int) $_SESSION['user']['id']) {
            $this->forbidden();
        }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée.');
            Flight::redirect('/orders');
            return;
        }

        OrderModel::softDelete($id);
        audit_log('order_soft_deleted', null, 'order', $id, [
            'commande' => '#' . $id,
        ]);
        set_flash('success', 'Commande supprimée (elle reste dans l’historique).');
        Flight::redirect('/orders');
    }

    /** GET /orders/trash : corbeille des commandes (gestionnaire/admin). */
    public function trash(): void
    {
        render('orders/trash', [
            'title'  => 'Corbeille des commandes',
            'orders' => OrderModel::trashed(),
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Commandes', 'url' => '/orders'],
                ['label' => 'Corbeille'],
            ],
        ]);
    }

    /** POST /orders/{id}/restore (gestionnaire/admin). */
    public function restore(int $id): void
    {
        if (!is_gestionnaire()) { $this->forbidden(); }
        if ($id <= 0 || OrderModel::withClient($id, true) === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée.');
            Flight::redirect('/orders/trash');
            return;
        }

        OrderModel::restore($id);
        audit_log('order_restored', null, 'order', $id, [
            'commande' => '#' . $id,
        ]);
        set_flash('success', 'Commande restaurée.');
        Flight::redirect('/orders/trash');
    }

    /** GET /orders/{id}/delete-permanent : confirmation (admin). */
    public function deletePermanentForm(int $id): void
    {
        if (!is_admin()) { $this->forbidden(); }
        $order = $id > 0 ? OrderModel::withClient($id, true) : null;
        if ($order === null) { $this->notFound(); return; }

        render('orders/delete-permanent', [
            'title'  => 'Supprimer définitivement la commande',
            'order'  => $order,
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Commandes', 'url' => '/orders'],
                ['label' => 'Corbeille', 'url' => '/orders/trash'],
                ['label' => 'Suppression définitive'],
            ],
        ]);
    }

    /** POST /orders/{id}/delete-permanent (admin). */
    public function deletePermanent(int $id): void
    {
        if (!is_admin()) { $this->forbidden(); }
        if ($id <= 0 || OrderModel::withClient($id, true) === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Action déjà effectuée.');
            Flight::redirect('/orders/trash');
            return;
        }

        try {
            OrderModel::deletePermanently($id);
            audit_log('order_deleted', null, 'order', $id, [
                'commande' => '#' . $id,
            ]);
            set_flash('success', 'Commande supprimée définitivement.');
        } catch (RuntimeException $error) {
            set_flash('error', $error->getMessage());
        }
        Flight::redirect('/orders/trash');
    }

    /** Lignes envoyées par le formulaire. */
    private function parseLines(): array
    {
        $lines = [];
        foreach ((array) ($_POST['lines'] ?? []) as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $qty = (int) ($line['qte'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $lines[] = ['product_id' => $productId, 'qte' => $qty];
        }
        return $lines;
    }

    private function cartLines(): array
    {
        $lines = [];
        foreach (Cart::items() as $item) {
            $lines[] = ['product_id' => $item['id'], 'qte' => $item['qte']];
        }
        return $lines;
    }

    /**
     * Met en forme les erreurs du modèle pour le formulaire HTML.
     * Les erreurs de ligne (lines.0, lines.1…) sont regroupées sous "lines".
     */
    private function formErrors(array $erreurs): array
    {
        $formatted = [];
        foreach ($erreurs as $champ => $message) {
            $cle = str_starts_with($champ, 'lines.') ? 'lines' : $champ;
            $texte = ucfirst($message) . '.';
            $formatted[$cle] = isset($formatted[$cle]) ? $formatted[$cle] . ' ' . $texte : $texte;
        }

        return $formatted;
    }

    private function renderForm(
        array $lines,
        int $clientId,
        array $errors,
        string $action = '/orders',
        string $title = 'Nouvelle commande',
        bool $isEdit = false
    ): void {
        if (is_gestionnaire()) {
            $crumbs = [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Commandes', 'url' => '/orders'],
            ];
        } elseif ($isEdit) {
            $crumbs = [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Mes commandes', 'url' => '/orders'],
            ];
        } else {
            $crumbs = [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Panier', 'url' => '/cart'],
            ];
        }
        $crumbs[] = ['label' => $isEdit ? $title : 'Nouvelle commande'];

        render('orders/form', [
            'title'    => $title,
            'lines'    => $lines,
            'clientId' => $clientId,
            'clients'  => is_gestionnaire() ? UserModel::allActive() : [],
            'products' => ProductModel::allActive(),
            'errors'   => $errors,
            'action'   => $action,
            'isEdit'   => $isEdit,
            'crumbs'   => $crumbs,
        ]);
    }
}
