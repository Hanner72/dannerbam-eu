<?php /** @var int $page @var int $pages @var string $route */ if ($pages > 1): ?>
<nav class="pagination">
    <?php for ($i = 1; $i <= $pages; $i++): ?>
        <?php if ($i === 1 || $i === $pages || abs($i - $page) <= 2): ?>
            <a href="<?= e(url($route, ['page' => $i])) ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
        <?php elseif (abs($i - $page) === 3): ?>
            <span>…</span>
        <?php endif; ?>
    <?php endfor; ?>
</nav>
<?php endif; ?>
