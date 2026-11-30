<section class="section">
    <div class="wrap wrap-xs">
        <form class="card pad-l form auth-card" method="post" action="<?= e(url('register')) ?>">
            <?= csrf_field() ?>
            <h1>Konto erstellen</h1>
            <p class="muted small">Für Forum, Downloads und Käufe.</p>
            <?php partial('partials/errors', ['errors' => $errors]); ?>
            <label class="field"><span>Benutzername</span><input type="text" name="username" value="<?= e($in['username']) ?>" minlength="3" maxlength="24" autocomplete="username" required></label>
            <label class="field"><span>E-Mail</span><input type="email" name="email" value="<?= e($in['email']) ?>" autocomplete="email" required></label>
            <label class="field"><span>Passwort <span class="muted">(min. 8 Zeichen)</span></span><input type="password" name="password" minlength="8" autocomplete="new-password" required></label>
            <label class="field"><span>Passwort wiederholen</span><input type="password" name="password2" minlength="8" autocomplete="new-password" required></label>
            <label class="hp" aria-hidden="true">Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
            <label class="check"><input type="checkbox" name="privacy" value="1" required> Ich habe die <a href="<?= e(url('page/datenschutz')) ?>" target="_blank">Datenschutzerklärung</a> gelesen.</label>
            <button class="btn btn-accent btn-block">Registrieren</button>
            <p class="muted small center">Schon dabei? <a href="<?= e(url('login')) ?>">Anmelden</a></p>
        </form>
    </div>
</section>
