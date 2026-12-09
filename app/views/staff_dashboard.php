<?php if ($events): ?>
<div class="card">
  <div class="card-h"><h2>Kommende Events</h2><a class="btn ghost sm" href="<?= e(url('shifts')) ?>">Alle Schichten →</a></div>
  <div class="grid g2" style="gap:10px">
  <?php foreach ($events as $ev): ?>
    <a class="ev" href="<?= e(url('info', ['id' => $ev['id']])) ?>">
      <div class="img" style="<?= $ev['image'] ? "background-image:url('" . e(url('img', ['f' => $ev['image']])) . "')" : '' ?>"><?= date_chip($ev['start_at']) ?></div>
      <div style="flex:1;min-width:0"><h3><?= e($ev['title']) ?></h3><div class="meta"><?= e(ev_when($ev)) ?></div><div class="meta"><?= e($ev['location']) ?></div><small class="hl-link">Alle Infos & Schichten →</small></div>
    </a>
  <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>

<div class="grid g2" style="align-items:start">
  <div class="card">
    <div class="card-h"><h2>Meine nächsten Einsätze</h2><a class="btn ghost sm" href="<?= e(url('mine')) ?>">Alle →</a></div>
    <?php if (!$mine): ?><div class="empty"><b>Noch nichts geplant</b>Schau bei den offenen Schichten vorbei.</div><?php endif; ?>
    <div class="grid" style="gap:10px">
    <?php foreach ($mine as $m): ?>
      <a class="ev" href="<?= e(url('info', ['id' => $m['event_id']])) ?>">
        <div class="img" style="<?= $m['image'] ? "background-image:url('" . e(url('img', ['f' => $m['image']])) . "')" : '' ?>"><?= date_chip($m['start_at']) ?></div>
        <div style="flex:1;min-width:0">
          <div class="row"><h3 style="margin:0"><?= e($m['event_title']) ?></h3><span class="sp"></span><?= status_badge($m['status']) ?></div>
          <div class="meta"><b><?= e($m['position']) ?></b> · <?= fdate($m['start_at']) ?>–<?= ftime($m['end_at']) ?></div>
          <div class="meta"><?= e($m['location']) ?></div>
        </div>
      </a>
    <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <div class="card-h"><h2>Offene Schichten</h2><a class="btn ghost sm" href="<?= e(url('shifts')) ?>">Alle →</a></div>
    <?php if (!$open): ?><div class="empty"><b>Gerade nichts offen</b>Neue Schichten erscheinen hier, sobald sie freigegeben sind.</div><?php endif; ?>
    <?php foreach (array_slice($open, 0, 6) as $s): ?>
      <div class="shift">
        <div class="shift-h">
          <span class="time"><?= date('d.m.', strtotime($s['start_at'])) ?> · <?= ftime($s['start_at']) ?>–<?= ftime($s['end_at']) ?></span>
          <div style="flex:1;min-width:160px"><b><?= e($s['position']) ?></b><br><a href="<?= e(url('info', ['id' => $s['event_id']])) ?>"><small><?= e($s['event_title']) ?></small></a></div>
          <div style="text-align:right"><small><?= $s['needed'] - $s['approved'] ?> Platz/Plätze frei</small></div>
        </div>
        <form method="post" action="<?= e(url('shifts')) ?>" style="margin-top:10px">
          <?= csrf_field() ?><input type="hidden" name="shift_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="back" value="dashboard">
          <button class="btn sm" name="a" value="apply">Ich bin dabei</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
</div>
