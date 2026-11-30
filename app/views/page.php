<section class="section">
    <div class="wrap wrap-narrow">
        <article class="prose card pad-l">
            <?= md($page['body']) ?>
        </article>
        <?php if (is_admin()): ?><p class="mt"><a class="btn btn-sm btn-ghost" href="<?= e(url('admin/pages/' . $page['slug'])) ?>"><?= icon('edit') ?> Bearbeiten</a></p><?php endif; ?>
    </div>
</section>
