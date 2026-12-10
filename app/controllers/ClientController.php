<?php

namespace app\controllers;

use app\models\UserModel;
use Flight;

class ClientController
{
    private function notFound(): void
    {
        Flight::response()->status(404);
        render('errors/404', [
            'title'  => 'Page introuvable',
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Erreur'],
            ],
        ]);
    }

    /** GET /clients */
    public function index(): void
    {
        $query = Flight::request()->query;
        $page  = max(1, (int) ($query['page'] ?? 1));
        $sort  = UserModel::normalizeSort((string) ($query['sort'] ?? 'nom'));
        $dir   = UserModel::normalizeDir((string) ($query['dir'] ?? 'asc'));
        $q     = trim((string) ($query['q'] ?? ''));

        $total   = UserModel::count($q);
        $pages   = max(1, (int) ceil($total / UserModel::perPage()));
        $page    = min($page, $pages);
        $clients = UserModel::paginate($page, $sort, $q, $dir);

        render('clients/index', [
            'title'   => 'Clients',
            'clients' => $clients,
            'page'    => $page,
            'pages'   => $pages,
            'sort'    => $sort,
            'dir'     => $dir,
            'q'       => $q,
            'crumbs'  => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Clients'],
            ],
        ]);
    }

    /** GET /clients/{id} */
    public function show(int $id): void
    {
        if ($id <= 0) { $this->notFound(); return; }

        $client = UserModel::find($id);
        if ($client === null) { $this->notFound(); return; }

        render('clients/show', [
            'title'  => 'Fiche client',
            'client' => $client,
            'orders' => UserModel::ordersOf($id), // 2 requetes au total
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Clients', 'url' => '/clients'],
                ['label' => $client['prenom'] . ' ' . $client['nom']],
            ],
        ]);
    }

    /** GET /clients/create */
    public function create(): void
    {
        render('clients/form', [
            'title'  => 'Nouveau client',
            'client' => null,
            'errors' => [],
            'action' => '/clients',
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Clients', 'url' => '/clients'],
                ['label' => 'Nouveau client'],
            ],
        ]);
    }

    /** POST /clients */
    public function store(): void
    {
        // Anti double envoi : le jeton caché n'est valable qu'une fois.
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé. Aucune création supplémentaire.');
            Flight::redirect('/clients');
            return;
        }

        [$data, $errors] = $this->validate($_POST);

        if ($errors !== []) {
            $_SESSION['old'] = $data;
            set_flash('error', 'Corrigez les champs indiqués.');
            render('clients/form', [
                'title'  => 'Nouveau client',
                'client' => null,
                'errors' => $errors,
                'action' => '/clients',
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Clients', 'url' => '/clients'],
                    ['label' => 'Nouveau client'],
                ],
            ]);
            return;
        }

        $data['mot_de_passe'] = password_hash(input('mot_de_passe'), PASSWORD_DEFAULT);
        $data['role_id']      = UserModel::utilisateurRoleId(); // jamais depuis le formulaire
        UserModel::create($data);

        unset($_SESSION['old']);
        set_flash('success', 'Client créé.');
        Flight::redirect('/clients'); // Post/Redirect/Get
    }

    /** GET /clients/{id}/edit */
    public function edit(int $id): void
    {
        $client = $id > 0 ? UserModel::find($id) : null;
        if ($client === null) { $this->notFound(); return; }

        render('clients/form', [
            'title'  => 'Modifier le client',
            'client' => $client,
            'errors' => [],
            'action' => '/clients/' . $id,
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Clients', 'url' => '/clients'],
                ['label' => $client['prenom'] . ' ' . $client['nom'], 'url' => '/clients/' . (int) $client['id']],
                ['label' => 'Modifier'],
            ],
        ]);
    }

    /** POST /clients/{id} */
    public function update(int $id): void
    {
        if ($id <= 0 || UserModel::find($id) === null) { $this->notFound(); return; }

        // Anti double envoi : le jeton caché n'est valable qu'une fois.
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé. Aucune modification supplémentaire.');
            Flight::redirect('/clients/' . $id);
            return;
        }

        [$data, $errors] = $this->validate($_POST, $id);

        if ($errors !== []) {
            $_SESSION['old'] = $data;
            set_flash('error', 'Corrigez les champs indiqués.');
            $client = UserModel::find($id);
            render('clients/form', [
                'title'  => 'Modifier le client',
                'client' => $client,
                'errors' => $errors,
                'action' => '/clients/' . $id,
                'crumbs' => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Clients', 'url' => '/clients'],
                    ['label' => ($client['prenom'] ?? '') . ' ' . ($client['nom'] ?? ''), 'url' => '/clients/' . $id],
                    ['label' => 'Modifier'],
                ],
            ]);
            return;
        }

        UserModel::update($id, $data); // role_id et estvalid intacts
        unset($_SESSION['old']);
        set_flash('success', 'Client modifié.');
        Flight::redirect('/clients/' . $id);
    }

    /** GET /clients/{id}/delete : confirmation */
    public function delete(int $id): void
    {
        $client = $id > 0 ? UserModel::find($id) : null;
        if ($client === null) { $this->notFound(); return; }

        render('clients/delete', [
            'title'  => 'Supprimer le client',
            'client' => $client,
            'orders' => UserModel::ordersOf($id),
            'crumbs' => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Clients', 'url' => '/clients'],
                ['label' => $client['prenom'] . ' ' . $client['nom'], 'url' => '/clients/' . (int) $client['id']],
                ['label' => 'Supprimer'],
            ],
        ]);
    }

    /** POST /clients/{id}/delete */
    public function destroy(int $id): void
    {
        if ($id <= 0 || UserModel::find($id) === null) { $this->notFound(); return; }

        // Anti double envoi : le jeton caché n'est valable qu'une fois.
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Suppression déjà effectuée. Aucune action supplémentaire.');
            Flight::redirect('/clients');
            return;
        }

        UserModel::deactivate($id); // estvalid = 0, aucune donnée liée effacée
        set_flash('success', 'Client désactivé.');
        Flight::redirect('/clients');
    }

    /** Validation serveur : retourne [donnees propres, erreurs par champ]. */
    private function validate(array $post, ?int $excludeId = null): array
    {
        $data = [
            'nom'    => input('nom'),
            'prenom' => input('prenom'),
            'email'  => input('email'),
        ];
        $errors = [];

        if (mb_strlen($data['nom']) < 2 || mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom doit faire entre 2 et 100 caractères.';
        }
        if (mb_strlen($data['prenom']) < 2 || mb_strlen($data['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom doit faire entre 2 et 100 caractères.';
        }
        if (filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false || mb_strlen($data['email']) > 255) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif (UserModel::emailExists($data['email'], $excludeId)) {
            $errors['email'] = 'Cette adresse est déjà utilisée.';
        }
        if ($excludeId === null && mb_strlen(input('mot_de_passe')) < 8) {
            $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        return [$data, $errors];
    }
}
