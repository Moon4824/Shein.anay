<?php

namespace app\controllers;

use app\models\CategoryModel;
use Flight;
use RuntimeException;

class CategoryController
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

    public function index(): void
    {
        render('categories/index', [
            'title'      => 'Catégories',
            'categories' => CategoryModel::all(),
            'crumbs'     => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Catégories'],
            ],
        ]);
    }

    public function create(): void
    {
        render('categories/form', [
            'title'    => 'Nouvelle catégorie',
            'category' => null,
            'errors'   => [],
            'action'   => '/categories',
            'crumbs'   => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Catégories', 'url' => '/categories'],
                ['label' => 'Nouvelle catégorie'],
            ],
        ]);
    }

    public function store(): void
    {
        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé.');
            Flight::redirect('/categories');
            return;
        }

        [$data, $errors] = $this->validate($_POST);
        if ($errors !== []) {
            set_old('category', $data);
            render('categories/form', [
                'title'    => 'Nouvelle catégorie',
                'category' => null,
                'errors'   => $errors,
                'action'   => '/categories',
                'crumbs'   => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Catégories', 'url' => '/categories'],
                    ['label' => 'Nouvelle catégorie'],
                ],
            ]);
            return;
        }

        CategoryModel::create($data['nom']);
        clear_old('category');
        set_flash('success', 'Catégorie créée.');
        Flight::redirect('/categories');
    }

    public function edit(int $id): void
    {
        $category = $id > 0 ? CategoryModel::find($id) : null;
        if ($category === null) { $this->notFound(); return; }

        render('categories/form', [
            'title'    => 'Modifier la catégorie',
            'category' => $category,
            'errors'   => [],
            'action'   => '/categories/' . $id,
            'crumbs'   => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Catégories', 'url' => '/categories'],
                ['label' => $category['nom']],
            ],
        ]);
    }

    public function update(int $id): void
    {
        $category = $id > 0 ? CategoryModel::find($id) : null;
        if ($category === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Formulaire déjà envoyé.');
            Flight::redirect('/categories');
            return;
        }

        [$data, $errors] = $this->validate($_POST);
        if ($errors !== []) {
            set_old('category', $data);
            render('categories/form', [
                'title'    => 'Modifier la catégorie',
                'category' => $category,
                'errors'   => $errors,
                'action'   => '/categories/' . $id,
                'crumbs'   => [
                    ['label' => 'Accueil', 'url' => '/products'],
                    ['label' => 'Catégories', 'url' => '/categories'],
                    ['label' => $category['nom']],
                ],
            ]);
            return;
        }

        CategoryModel::update($id, $data['nom']);
        clear_old('category');
        set_flash('success', 'Catégorie modifiée.');
        Flight::redirect('/categories');
    }

    public function delete(int $id): void
    {
        $category = $id > 0 ? CategoryModel::find($id) : null;
        if ($category === null) { $this->notFound(); return; }

        render('categories/delete', [
            'title'    => 'Supprimer la catégorie',
            'category' => $category,
            'crumbs'   => [
                ['label' => 'Accueil', 'url' => '/products'],
                ['label' => 'Catégories', 'url' => '/categories'],
                ['label' => $category['nom']],
            ],
        ]);
    }

    public function destroy(int $id): void
    {
        $category = $id > 0 ? CategoryModel::find($id) : null;
        if ($category === null) { $this->notFound(); return; }

        if (!consume_form_token($_POST['_form_token'] ?? null)) {
            set_flash('error', 'Suppression déjà effectuée.');
            Flight::redirect('/categories');
            return;
        }

        try {
            CategoryModel::softDelete($id);
            set_flash('success', 'Catégorie supprimée.');
        } catch (RuntimeException $e) {
            set_flash('error', $e->getMessage());
        }

        Flight::redirect('/categories');
    }

    private function validate(array $post): array
    {
        $data = ['nom' => input('nom')];
        $errors = [];
        if (mb_strlen($data['nom']) < 2 || mb_strlen($data['nom']) > 100) {
            $errors['nom'] = 'Le nom doit faire entre 2 et 100 caractères.';
        }
        return [$data, $errors];
    }
}
