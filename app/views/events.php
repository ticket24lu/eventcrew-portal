<div class="card">
  <div class="card-h">
    <div class="row">
      <a class="btn <?= $show === 'upcoming' ? 'dark' : 'ghost' ?> sm" href="<?= e(url('events')) ?>">Kommende</a>
      <a class="btn <?= $show === 'past' ? 'dark' : 'ghost' ?> sm" href="<?= e(url('events', ['show' => 'past'])) ?>">Vergangene</a>
    </div>
    <details <?= !$events && $show === 'upcoming' ? 'open' : '' ?>><summary class="btn sm">+ Neues Event</summary>
      <form method="post" enctype="multipart/form-data" class="card flat" style="margin-top:10px;min-width:min(620px,84vw)">
        <?= csrf_field() ?><input type="hidden" name="a" value="create">
        <?php $v = []; require APP_DIR . '/views/ev_fields.php'; ?>
        <button class="btn">Event anlegen</button>
      </form>
    </details>
  </div>
  <?php if (!$events): ?><div class="empty"><b>Keine Events</b><?= $show === 'upcoming' ? 'Lege oben dein erstes Event an.' : 'Noch keine vergangenen Events.' ?></div><?php endif; ?>
  <div class="grid g2" style="gap:12px">
  <?php foreach ($events as $ev): $pct = $ev['needed'] ? min(100, round($ev['filled'] / $ev['needed'] * 100)) : 0; ?>
    <a class="ev" href="<?= e(url('event', ['id' => $ev['id']])) ?>" style="<?= $ev['status'] !== 'active' ? 'opacity:.6' : '' ?>">
      <div class="img" style="<?= $ev['image'] ? "background-image:url('" . e(url('img', ['f' => $ev['image']])) . "')" : '' ?>"><?= date_chip($ev['start_at']) ?></div>
      <div style="flex:1;min-width:0">
        <h3><?= e($ev['title']) ?></h3>
        <div class="meta"><?= fdate($ev['start_at']) ?><?= $ev['end_at'] && substr($ev['end_at'], 0, 10) !== substr((string) $ev['start_at'], 0, 10) ? ' – ' . date('d.m.', strtotime($ev['end_at'])) : '' ?></div>
        <div class="meta"><?= e(mb_strimwidth((string) $ev['location'], 0, 60, '…')) ?></div>
        <div class="row" style="margin-top:6px;gap:6px">
          <?= $ev['status'] !== 'active' ? '<span class="b">Versteckt</span>' : '' ?>
          <?= $ev['pending'] ? '<span class="b or">' . (int) $ev['pending'] . ' Anfragen</span>' : '' ?>
        </div>
        <?php if ($ev['needed']): ?>
          <div class="bar <?= $pct >= 100 ? 'full' : '' ?>"><i style="width:<?= $pct ?>%"></i></div>
          <small><?= (int) $ev['filled'] ?>/<?= (int) $ev['needed'] ?> Plätze bestätigt</small>
        <?php else: ?><small class="muted">Noch keine Schichten</small><?php endif; ?>
      </div>
    </a>
  <?php endforeach; ?>
  </div>
</div>
