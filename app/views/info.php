<?php
$back = 'info';
$facts = array_filter([
  'when'    => [t('Wann'), ev_when($ev)],
  'place'   => [t('Ort'), trim($ev['location'] . ($ev['address'] ? ', ' . $ev['address'] : ''), ', ')],
  'meet'    => [t('Treffpunkt'), $ev['meet_point']],
  'dress'   => [t('Dresscode / Mitbringen'), $ev['dresscode']],
  'contact' => [t('Kontakt'), trim($ev['contact_name'] . ' · ' . $ev['contact_phone'], ' ·')],
], fn($f) => (string) $f[1] !== '');
$maps = trim($ev['location'] . ($ev['address'] ? ', ' . $ev['address'] : ''), ', ');
?>
<?php if ($ev['status'] !== 'active'): ?><div class="flash warn"><?= e(t('Dieses Event ist versteckt – nur Event-Manager sehen es.')) ?></div><?php endif; ?>
<div class="grid info-grid" style="align-items:start">
  <div>
    <div class="card">
      <h2><?= e(t('Alle Infos')) ?></h2>
      <dl class="facts">
        <?php foreach ($facts as $k => [$label, $v]): ?><dt><?= e($label) ?></dt><dd><?= e($v) ?>
          <?php if ($k === 'place' && $maps !== ''): ?> · <a href="https://www.google.com/maps/search/?api=1&query=<?= e(rawurlencode($maps)) ?>" target="_blank" rel="noopener"><?= e(t('Karte')) ?> ↗</a><?php endif; ?>
          <?php if ($k === 'place' && preg_match('#^https?://#i', (string) ($ev['location_url'] ?? ''))): ?> · <a href="<?= e($ev['location_url']) ?>" target="_blank" rel="noopener"><?= e(t('Webseite')) ?> ↗</a><?php endif; ?>
          <?php if ($k === 'contact' && $ev['contact_phone']): ?> · <a href="tel:<?= e(preg_replace('/[^\d+]/', '', $ev['contact_phone'])) ?>"><?= e(t('Anrufen')) ?></a><?php endif; ?></dd><?php endforeach; ?>
      </dl>
      <?php if (trim((string) $ev['info']) !== ''): ?><div class="infotext"><?= nl2br(e($ev['info'])) ?></div><?php endif; ?>
    </div>
    <div class="card">
      <div class="card-h"><h2><?= e(t('Schichten')) ?></h2><span class="muted" style="font-size:14px"><?= e(t('Tippe auf „Ich bin dabei“')) ?></span></div>
      <?php if (!$shifts): ?><div class="empty"><b><?= e(t('Noch keine Schichten freigegeben')) ?></b><?= e(t('Schau bald wieder vorbei.')) ?></div><?php endif; ?>
      <?php $multi = is_multiday($ev); $lastDay = '';
      foreach ($shifts as $s) {
          $d = substr($s['start_at'], 0, 10);
          if ($multi && $d !== $lastDay) { echo '<div class="dayh"><b>' . e(day_label($d)) . '</b></div>'; $lastDay = $d; }
          require APP_DIR . '/views/shift_row.php';
      } ?>
    </div>
  </div>
  <div class="card poster">
    <img src="<?= $ev['image'] ? e(url('img', ['f' => $ev['image']])) : 'assets/logo-full.jpg' ?>" alt="<?= e($ev['title']) ?>">
  </div>
</div>
