<?php /** @var array $v */ ?>
<article class="video-card">
    <?php partial('partials/yt_embed', ['v' => $v]); ?>
    <div class="video-card-body">
        <h3 class="video-title"><a href="https://www.youtube.com/watch?v=<?= e($v['id']) ?>" target="_blank" rel="noopener"><?= e($v['title']) ?></a></h3>
        <div class="muted small"><?= e(time_ago($v['published'])) ?><?= $v['views'] ? ' · ' . number_format($v['views'], 0, ',', '.') . ' Aufrufe' : '' ?></div>
    </div>
</article>
