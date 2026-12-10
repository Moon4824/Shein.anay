<?php $isBackOffice = is_gestionnaire(); ?>
<?php if ($isBackOffice): ?>
        <footer class="site-footer admin-footer">
            <span>© <?= date('Y') ?> shein.anay — Espace gestion</span>
            <span class="muted">Projet académique ITUniversity</span>
        </footer>
    </div>
</div>
<?php else: ?>
<footer class="site-footer shop-footer">
    <div class="footer-inner">
        <div class="footer-brand">
            <div class="brand">shein<span>.anay</span></div>
            <p class="muted">Votre boutique en ligne simple et fiable.</p>
        </div>
        <div class="footer-links">
            <p class="footer-title">Navigation</p>
            <a href="/products">Produits</a>
            <a href="<?= is_utilisateur() ? '/cart' : '/login?redirect=' . e(urlencode('/cart')) ?>">Panier</a>
            <?php if (is_utilisateur()): ?>
                <a href="/orders">Mes commandes</a>
            <?php endif; ?>
        </div>
        <div class="footer-links">
            <p class="footer-title">Compte</p>
            <?php if (is_utilisateur()): ?>
                <a href="/orders">Mon espace</a>
            <?php else: ?>
                <a href="/login">Connexion</a>
                <a href="/register">Inscription</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="footer-bottom">
        <span>© <?= date('Y') ?> shein.anay — Projet académique ITUniversity</span>
    </div>
</footer>
<?php endif; ?>
</body>
</html>
