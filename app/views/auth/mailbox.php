<main>
    <div class="page-header">
        <div>
            <h1 class="page-title"><?= e($title ?? 'Boîte mail (simulation)') ?></h1>
            <p class="muted">Simulation locale des e-mails envoyés par l’application (mot de passe oublié).</p>
        </div>
    </div>

    <div class="card">
        <?php if ($mails === []): ?>
            <div class="empty-state" role="status">
                <p>Aucun e-mail simulé pour le moment.</p>
                <p class="muted">Faites une demande “Mot de passe oublié”, puis revenez ici.</p>
            </div>
        <?php else: ?>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr><th>Message</th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($mails as $mail): ?>
                        <?php
                            $link = '';
                            if (preg_match('/link=(\S+)/', (string) $mail, $m)) {
                                $link = $m[1];
                            }
                        ?>
                        <tr>
                            <td>
                                <div style="margin-bottom:6px;"><?= e($mail) ?></div>
                                <?php if ($link !== ''): ?>
                                    <a class="btn btn-primary btn-sm" href="<?= e($link) ?>">Ouvrir le lien de réinitialisation</a>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <div class="form-actions" style="margin-top:16px; justify-content:flex-start;">
            <a class="btn btn-ghost" href="/forgot-password">Retour</a>
        </div>
    </div>
</main>
