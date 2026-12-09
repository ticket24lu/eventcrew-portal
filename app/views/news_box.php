<?php if (!empty($news)): ?>
<div class="card newsbox">
  <div class="card-h"><h2>📣 <?= e(t('Neuigkeiten')) ?></h2><a class="btn ghost sm" href="<?= e(url('news')) ?>"><?= e(t('Alle')) ?> →</a></div>
  <?php foreach ($news as $n): ?>
    <div class="newsitem <?= $n['pinned'] ? 'pinned' : '' ?>">
      <div class="row"><b><?= e($n['title']) ?></b><?= $n['pinned'] ? '<span class="b or">' . e(t('Wichtig')) . '</span>' : '' ?><span class="sp"></span><small><?= e(lu_date($n['created_at'])) ?></small></div>
      <div class="newsbody clamp"><?= nl2br(e($n['body'])) ?></div>
      <?php if ($n['event_id'] && $n['event_title']): ?><a href="<?= e(url('info', ['id' => $n['event_id']])) ?>"><small class="hl-link"><?= e($n['event_title']) ?> →</small></a><?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>
<?php endif; ?>
