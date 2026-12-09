<?php if (!$byEvent): ?>
  <div class="card"><div class="empty"><b><?= e(t('Aktuell keine offenen Schichten')) ?></b><?= e(t('Sobald neue Schichten freigegeben werden, erscheinen sie hier.')) ?></div></div>
<?php endif; ?>
<?php foreach ($byEvent as $grp): $ev = $grp['event']; ?>
  <div class="card">
    <a class="ev" href="<?= e(url('info', ['id' => $ev['event_id']])) ?>" style="border:0;padding:0;margin-bottom:14px">
      <div class="img" style="<?= $ev['image'] ? "background-image:url('" . e(url('img', ['f' => $ev['image']])) . "')" : '' ?>"><?= date_chip($ev['start_at']) ?></div>
      <div><h2 style="margin-bottom:4px"><?= e($ev['event_title']) ?></h2><div class="meta"><?= e($ev['location']) ?></div><small class="hl-link"><?= e(t('Alle Infos zum Event')) ?> →</small></div>
    </a>
    <?php foreach ($grp['shifts'] as $s) { require APP_DIR . '/views/shift_row.php'; } ?>
  </div>
<?php endforeach; ?>
