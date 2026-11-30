<section class="section">
    <div class="wrap wrap-xs">
        <form class="card pad-l form auth-card" method="post" action="<?= e(url('login')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <h1>Anmelden</h1>
            <?php partial('partials/errors', ['errors' => $errors]); ?>
            <label class="field"><span>Benutzername oder E-Mail</span><input type="text" name="login" value="<?= e($login) ?>" autocomplete="username" required autofocus></label>
            <label class="field"><span>Passwort</span><input type="password" name="password" autocomplete="current-password" required></label>
            <button class="btn btn-accent btn-block">Anmelden</button>
            <p class="muted small center">Noch kein Konto? <a href="<?= e(url('register')) ?>">Jetzt registrieren</a></p>
        </form>
    </div>
</section>
