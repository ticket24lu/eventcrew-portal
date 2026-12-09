<?php $st = $mineSt[$s['id']] ?? null; $free = $s['needed'] - $s['approved']; ?>
<div class="shift <?= $st === 'approved' ? 'mine' : '' ?>">
  <div class="shift-h">
    <span class="time"><?= e(day_label(substr($s['start_at'], 0, 10), false)) ?> · <?= ftime($s['start_at']) ?>–<?= ftime($s['end_at']) ?></span>
    <div style="flex:1;min-width:160px"><b><?= e($s['position']) ?></b><br>
      <small><?= e($free > 0 ? t('%1$d von %2$d Plätzen frei', $free, (int) $s['needed']) : t('Voll besetzt')) ?></small>
      <?php if ($s['notes']): ?><br><small>ℹ️ <?= e($s['notes']) ?></small><?php endif; ?>
      <?php if (!empty($names[$s['id']])): ?><div class="names"><?php foreach ($names[$s['id']] as $n): ?><span><?= e($n) ?></span><?php endforeach; ?></div><?php endif; ?></div>
  </div>
  <form method="post" action="<?= e(url('shifts')) ?>" class="row" style="margin-top:10px">
    <?= csrf_field() ?><input type="hidden" name="shift_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="back" value="<?= e($back ?? 'shifts') ?>">
    <?php if ($st === 'pending' || $st === 'approved'): ?>
      <?= status_badge($st) ?><span class="sp"></span>
      <button class="btn ghost sm" name="a" value="withdraw" data-confirm="<?= e(t('Wirklich abmelden?')) ?>"><?= e(t('Austragen')) ?></button>
    <?php elseif ($st === 'rejected'): ?>
      <?= status_badge($st) ?>
    <?php elseif ($free > 0 && strtotime($s['start_at']) > time()): ?>
      <input type="text" name="note" placeholder="<?= e(t('Nachricht an den Event-Manager (optional)')) ?>" maxlength="250" style="flex:1;min-width:180px;padding:7px 10px">
      <button class="btn" name="a" value="apply"><?= e(t('Ich bin dabei')) ?></button>
    <?php elseif ($free <= 0): ?><span class="b"><?= e(t('Voll')) ?></span><?php endif; ?>
  </form>
</div>
