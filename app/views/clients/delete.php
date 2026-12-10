<?php include __DIR__ . '/../partials/header.php'; ?>

<?php $crumbs = [
    ['label' => 'Accueil', 'url' => '/products'],
    ['label' => 'Clients', 'url' => '/clients'],
    ['label' => $client['prenom'] . ' ' . $client['nom'], 'url' => '/clients/' . (int) $client['id']],
    ['label' => 'Supprimer'],
]; ?>
<?php include __DIR__ . '/../partials/breadcrumb.php'; ?>

<main>
    <div class="page-header">
        <h1 class="page-title">Supprimer le client</h1>
        <div class="page-actions">
            <a class="btn btn-ghost" href="/clients/<?= (int) $client['id'] ?>">← Retour</a>
        </div>
    </div>

    <div class="card" style="max-width: 760px;">
        <p>Vous êtes sur le point de désactiver le client <strong><?= e($client['prenom'] . ' ' . $client['nom']) ?></strong>.</p>

        <div class="alert alert-error" role="alert">
            Le client sera désactivé (suppression logique, <code>estvalid = 0</code>). L'historique sera conservé. Cette action est définitive depuis l'interface.
        </div>

        <?php if ($orders !== []): ?>
            <div class="alert alert-info" role="status">
                Ce client a <strong><?= count($orders) ?></strong> commande(s) enregistrée(s). La suppression physique est interdite par la contrainte <code>RESTRICT</code> : le compte sera désactivé et l'historique des commandes conservé.
            </div>
        <?php endif; ?>

        <form method="post" action="/clients/<?= (int) $client['id'] ?>/delete">
            <?= \app\security\Csrf::field() ?>
            <?= form_token_field() ?>
            <div class="form-actions" style="justify-content:flex-start;">
                <button type="submit" class="btn btn-danger">Confirmer la suppression</button>
                <a class="btn btn-ghost" href="/clients/<?= (int) $client['id'] ?>">Annuler</a>
            </div>
        </form>
    </div>
</main>

<?php include __DIR__ . '/../partials/footer.php'; ?>
