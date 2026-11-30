<section class="section">
    <div class="wrap wrap-narrow center">
        <div class="error-code"><?= (int)$code ?></div>
        <p class="lead"><?= e($message) ?></p>
        <a class="btn btn-accent" href="<?= e(url()) ?>">Zur Startseite</a>
    </div>
</section>
