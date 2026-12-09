<div class="grid g4" style="margin-bottom:18px">
  <div class="card stat accent"><div class="n"><?= $stats['pending'] ?></div><div class="l"><?= e(t('Anmeldungen warten auf Freigabe')) ?></div></div>
  <div class="card stat"><div class="n"><?= max(0, $stats['open']) ?></div><div class="l"><?= e(t('offene Plätze in kommenden Schichten')) ?></div></div>
  <div class="card stat"><div class="n"><?= $stats['events'] ?></div><div class="l"><?= e(t('kommende Events')) ?></div></div>
  <a class="card stat" href="<?= e(url('staff')) ?>" style="text-decoration:none"><div class="n"><?= $stats['invited'] ?></div><div class="l"><?= e(t('Einladungen noch nicht angenommen')) ?></div></a>
</div>

<div class="grid g2" style="align-items:start">
  <div>
  <div class="card">
    <div class="card-h"><h2><?= e(t('Anmeldungen zur Freigabe')) ?></h2><span class="b or"><?= count($pending) ?></span></div>
    <?php if (!$pending): ?>
      <div class="empty"><b><?= e(t('Alles erledigt')) ?></b><?= e(t('Keine offenen Anmeldungen.')) ?></div>
    <?php else: ?>
      <div class="people">
      <?php foreach ($pending as $a): ?>
        <div class="person">
          <span class="av"><?= initials($a['name']) ?></span>
          <div style="flex:1;min-width:0">
            <div class="n"><?= e($a['name']) ?></div>
            <small><?= e($a['event_title']) ?> · <?= e($a['position']) ?> · <?= fdate($a['start_at']) ?>–<?= ftime($a['end_at']) ?> · <?= (int) $a['approved'] ?>/<?= (int) $a['needed'] ?> <?= e(t('besetzt')) ?></small>
            <?php if ($a['note']): ?><br><small>„<?= e($a['note']) ?>“</small><?php endif; ?>
          </div>
          <form method="post" action="<?= e(url('event', ['id' => $a['event_id']])) ?>" class="row">
            <?= csrf_field() ?><input type="hidden" name="aid" value="<?= (int) $a['id'] ?>"><input type="hidden" name="back" value="dashboard">
            <button class="btn ok sm" name="a" value="approve">✓ <?= e(t('Bestätigen')) ?></button>
            <button class="btn bad sm" name="a" value="reject" title="<?= e(t('Ablehnen')) ?>">✕</button>
          </form>
        </div>
      <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
  <?php require APP_DIR . '/views/news_box.php'; ?>
  <?php if (!$news): ?><div class="card"><div class="empty"><b><?= e(t('Noch keine Neuigkeiten')) ?></b><a href="<?= e(url('news')) ?>"><?= e(t('Erste Information fürs Team schreiben')) ?> →</a></div></div><?php endif; ?>
  </div>

  <div class="card">
    <div class="card-h"><h2><?= e(t('Nächste Events')) ?></h2><a class="btn ghost sm" href="<?= e(url('events')) ?>"><?= e(t('Alle Events')) ?> →</a></div>
    <?php if (!$upcoming): ?>
      <div class="empty"><b><?= e(t('Noch keine Events')) ?></b><a href="<?= e(url('events')) ?>"><?= e(t('Erstes Event anlegen')) ?> →</a></div>
    <?php endif; ?>
    <div class="grid" style="gap:10px">
    <?php foreach ($upcoming as $ev): $pct = $ev['needed'] ? min(100, round($ev['filled'] / $ev['needed'] * 100)) : 0; ?>
      <a class="ev" href="<?= e(url('event', ['id' => $ev['id']])) ?>">
        <div class="img" style="<?= $ev['image'] ? "background-image:url('" . e(url('img', ['f' => $ev['image']])) . "')" : '' ?>"><?= date_chip($ev['start_at']) ?></div>
        <div style="flex:1;min-width:0">
          <h3><?= e($ev['title']) ?></h3>
          <div class="meta"><?= e(ev_when($ev)) ?><?= $ev['location'] ? ' · ' . e(mb_strimwidth($ev['location'], 0, 48, '…')) : '' ?></div>
          <?php if ($ev['shift_count']): ?>
            <div class="bar <?= $pct >= 100 ? 'full' : '' ?>"><i style="width:<?= $pct ?>%"></i></div>
            <small><?= e(t('%1$d von %2$d Personen eingeplant', (int) $ev['filled'], (int) $ev['needed'])) ?></small>
          <?php else: ?><small class="b"><?= e(t('Noch keine Schichten geplant')) ?></small><?php endif; ?>
        </div>
      </a>
    <?php endforeach; ?>
    </div>
  </div>
</div>
