<section class="page-head">
    <div class="wrap">
        <h1>Shop &amp; Downloads</h1>
        <p class="muted">3D-Druck-Konstruktionen, Software und Tools – viele davon gratis.</p>
        <form class="filterbar" method="get" action="<?= e(url('shop')) ?>">
            <?php if (!config('pretty_urls')): ?><input type="hidden" name="r" value="shop"><?php endif; ?>
            <div class="chips">
                <a href="<?= e(url('shop', array_filter(['q' => $search, 'sort' => $sort]))) ?>" class="chip <?= $type === '' && !$printed ? 'active' : '' ?>">Alle</a>
                <?php foreach (product_types() as $k => $label): ?>
                    <a href="<?= e(url('shop', array_filter(['type' => $k, 'q' => $search, 'sort' => $sort]))) ?>" class="chip <?= $type === $k && !$printed ? 'active' : '' ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
                <a href="<?= e(url('shop', array_filter(['printed' => 1, 'q' => $search, 'sort' => $sort]))) ?>" class="chip <?= $printed ? 'active' : '' ?>"><?= icon('box', 'ico-s') ?> Gedruckt erhältlich</a>
            </div>
            <input type="hidden" name="type" value="<?= e($type) ?>">
            <div class="filter-right">
                <label class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Suchen…"></label>
                <select name="sort" onchange="this.form.submit()">
                    <option value="new" <?= $sort === 'new' ? 'selected' : '' ?>>Neueste</option>
                    <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Beliebteste</option>
                    <option value="price" <?= $sort === 'price' ? 'selected' : '' ?>>Preis</option>
                </select>
            </div>
        </form>
    </div>
</section>
<section class="section section-tight">
    <div class="wrap">
        <?php if ($products): ?>
            <div class="grid grid-4">
                <?php foreach ($products as $p) partial('partials/product_card', ['p' => $p]); ?>
            </div>
        <?php else: ?>
            <div class="empty">Keine Produkte gefunden.</div>
        <?php endif; ?>
    </div>
</section>
