<section class="section section-tight"><div class="wrap admin-layout">
<?php partial('admin/_nav'); ?>
<div class="admin-main">
    <div class="head-row"><h1>Benutzer</h1>
        <form method="get" action="<?= e(url('admin/users')) ?>"><?php if (!config('pretty_urls')): ?><input type="hidden" name="r" value="admin/users"><?php endif; ?><label class="search"><?= icon('search') ?><input type="search" name="q" value="<?= e($search) ?>" placeholder="Suchen…"></label></form>
    </div>
    <div class="table-wrap card">
        <table class="table">
            <thead><tr><th>Benutzer</th><th>Registriert</th><th>Letzter Login</th><th>Beiträge</th><th>Käufe</th><th>Rolle</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($users as $usr): ?>
                <tr class="<?= $usr['banned'] ? 'row-muted' : '' ?>">
                    <td><strong><?= e($usr['username']) ?></strong><div class="muted small"><?= e($usr['email']) ?></div></td>
                    <td class="small nowrap"><?= e(fmt_date($usr['created_at'], false)) ?></td>
                    <td class="small nowrap"><?= e(fmt_date($usr['last_login'])) ?></td>
                    <td><?= (int)$usr['posts'] ?></td>
                    <td><?= (int)$usr['purchases'] ?></td>
                    <td><?= $usr['role'] === 'admin' ? '<span class="badge badge-accent">Admin</span>' : 'User' ?><?= $usr['banned'] ? ' <span class="badge badge-warn">gesperrt</span>' : '' ?></td>
                    <td class="nowrap">
                        <form method="post" class="inline-form"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$usr['id'] ?>">
                            <button class="btn btn-xs btn-ghost" name="do" value="ban"><?= $usr['banned'] ? 'Entsperren' : 'Sperren' ?></button>
                            <button class="btn btn-xs btn-ghost" name="do" value="admin" data-confirm-btn="Rolle ändern?"><?= $usr['role'] === 'admin' ? '→ User' : '→ Admin' ?></button>
                            <button class="btn btn-xs btn-ghost btn-danger-text" name="do" value="delete" data-confirm-btn="Benutzer löschen? Beiträge bleiben anonym erhalten."><?= icon('trash') ?></button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</div></section>
