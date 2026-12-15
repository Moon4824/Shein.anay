<?php if (!empty($crumbs)): ?>
    <nav class="breadcrumb" aria-label="Fil d'Ariane">
        <ol>
            <?php $lastIndex = count($crumbs) - 1; ?>
            <?php foreach ($crumbs as $i => $crumb): ?>
                <li>
                    <?php if ($i !== $lastIndex && !empty($crumb['url'])): ?>
                        <a href="<?= e($crumb['url']) ?>"><?= e(t($crumb['label'])) ?></a>
                    <?php else: ?>
                        <span aria-current="page"><?= e(t($crumb['label'])) ?></span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ol>
    </nav>
<?php endif; ?>
