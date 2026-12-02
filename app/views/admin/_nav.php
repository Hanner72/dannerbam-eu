<?php
$cur = explode('/', current_route())[1] ?? '';
$pending = (int)q_val("SELECT COUNT(*) FROM orders WHERE status = 'pending'")
    + (int)q_val("SELECT COUNT(DISTINCT o.id) FROM orders o JOIN order_items i ON i.order_id = o.id WHERE o.status = 'paid' AND i.kind = 'physical'");
$items = ['' => ['Dashboard', 'grid'], 'products' => ['Produkte', 'cube'], 'orders' => ['Bestellungen', 'cart'],
    'forum' => ['Forum', 'chat'], 'users' => ['Benutzer', 'user'], 'pages' => ['Seiten', 'file'],
    'settings' => ['Einstellungen', 'settings'], 'update' => ['System-Update', 'refresh']];
if ($cur === 'product') $cur = 'products';
if ($cur === 'order') $cur = 'orders';
?>
<aside class="admin-nav">
    <?php foreach ($items as $k => [$label, $ic]): ?>
        <a href="<?= e(url('admin' . ($k ? '/' . $k : ''))) ?>" class="<?= $cur === $k ? 'active' : '' ?>">
            <?= icon($ic) ?> <?= e($label) ?>
            <?php if ($k === 'orders' && $pending): ?><span class="pill"><?= $pending ?></span><?php endif; ?>
        </a>
    <?php endforeach; ?>
</aside>
