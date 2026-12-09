<?php
$back = 'info';
$facts = array_filter([
  'Wann' => ev_when($ev),
  'Ort' => trim($ev['location'] . ($ev['address'] ? ', ' . $ev['address'] : ''), ', '),
  'Treffpunkt' => $ev['meet_point'],
  'Dresscode / Mitbringen' => $ev['dresscode'],
  'Kontakt' => trim($ev['contact_name'] . ' · ' . $ev['contact_phone'], ' ·'),
]);
$maps = trim($ev['address'] ?: $ev['location']);
?>
<?php if ($ev['status'] !== 'active'): ?><div class="flash warn">Dieses Event ist versteckt – nur Event-Manager sehen es.</div><?php endif; ?>
<div class="grid info-grid" style="align-items:start">
  <div>
    <div class="card">
      <h2>Alle Infos</h2>
      <dl class="facts">
        <?php foreach ($facts as $k => $v): ?><dt><?= e($k) ?></dt><dd><?= e($v) ?><?php if ($k === 'Ort' && $maps !== ''): ?> · <a href="https://www.google.com/maps/search/?api=1&query=<?= e(rawurlencode($maps)) ?>" target="_blank" rel="noopener">Karte ↗</a><?php endif; ?><?php if ($k === 'Kontakt' && $ev['contact_phone']): ?> · <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $ev['contact_phone'])) ?>">Anrufen</a><?php endif; ?></dd><?php endforeach; ?>
      </dl>
      <?php if (trim((string) $ev['info']) !== ''): ?><div class="infotext"><?= nl2br(e($ev['info'])) ?></div><?php endif; ?>
    </div>
    <div class="card">
      <div class="card-h"><h2>Schichten</h2><span class="muted" style="font-size:14px">Tippe auf „Ich bin dabei“</span></div>
      <?php if (!$shifts): ?><div class="empty"><b>Noch keine Schichten freigegeben</b>Schau bald wieder vorbei.</div><?php endif; ?>
      <?php foreach ($shifts as $s) { require APP_DIR . '/views/shift_row.php'; } ?>
    </div>
  </div>
  <div class="card poster">
    <img src="<?= $ev['image'] ? e(url('img', ['f' => $ev['image']])) : 'assets/logo-full.jpg' ?>" alt="Flyer <?= e($ev['title']) ?>">
  </div>
</div>
