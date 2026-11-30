<?php /** @var array $v */ ?>
<div class="yt-embed consent-box" data-consent="youtube" data-yt="<?= e($v['id']) ?>" data-title="<?= e($v['title']) ?>">
    <img src="<?= e(youtube_thumb($v['id'], !empty($big) ? 'maxresdefault' : 'hqdefault')) ?>" alt="" loading="lazy" onerror="this.src='<?= e(youtube_thumb($v['id'])) ?>'">
    <button class="yt-play" data-consent-accept="youtube" aria-label="Video abspielen: <?= e($v['title']) ?>"><?= icon('play') ?></button>
    <span class="yt-note">Beim Abspielen werden Daten an YouTube übertragen.</span>
</div>
