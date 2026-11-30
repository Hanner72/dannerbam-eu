<?php /** @var array $p */ $types = product_types(); ?>
<a class="product-card" href="<?= e(url('shop/' . $p['slug'])) ?>">
    <div class="product-thumb">
        <?php if ($p['cover_image']): ?>
            <img src="<?= e(media_url($p['cover_image'])) ?>" alt="" loading="lazy">
        <?php else: ?>
            <div class="product-thumb-ph"><?= icon($p['type'] === 'software' ? 'code' : 'cube', 'ico-xl') ?></div>
        <?php endif; ?>
        <span class="badge badge-type type-<?= e($p['type']) ?>"><?= e($types[$p['type']] ?? $p['type']) ?></span>
        <?php if (!$p['published']): ?><span class="badge badge-warn badge-tr">Entwurf</span><?php endif; ?>
    </div>
    <div class="product-body">
        <h3><?= e($p['title']) ?></h3>
        <p class="muted small"><?= e(excerpt((string)$p['summary'], 90)) ?></p>
        <div class="product-foot">
            <span class="price <?= (int)$p['price_cents'] === 0 ? 'price-free' : '' ?>"><?= e(money((int)$p['price_cents'])) ?></span>
            <span class="muted small"><?= icon('download') ?> <?= (int)$p['downloads_count'] ?></span>
        </div>
    </div>
</a>
