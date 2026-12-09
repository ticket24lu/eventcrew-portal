<?php
/* Flyer als Webansicht (gleiches Design wie das PDF). Erwartet: $ev, $fs (freigegebene Schichten mit Zaehlern), optional $withQr, $fk (Event-Schluessel fuer Gaeste) */
$fk = $fk ?? '';
$fl = (array) cfg('flyer', []);
$imgSrc = $ev['image'] ? url('img', ['f' => $ev['image']] + ($fk !== '' ? ['k' => $fk] : [])) : 'assets/logo-full.jpg';
$multi = is_multiday($ev);
$place = trim($ev['location'] . ($ev['address'] ? ', ' . $ev['address'] : ''), ', ');
$contact = trim(($ev['contact_name'] ?: ($fl['contact'] ?? '')) . ' ' . ($ev['contact_phone'] ?: ($fl['phone'] ?? '')));
$pdfQ = ['id' => $ev['id']] + ($fk !== '' ? ['k' => $fk] : []);
?>
<div class="flyerwrap">
  <div class="flyer" role="img" aria-label="<?= e(t('Flyer')) ?>: <?= e($ev['title']) ?>">
    <div class="fl-img <?= $ev['image'] ? 'own' : '' ?>"><img src="<?= e($imgSrc) ?>" alt=""></div>
    <div class="fl-body">
      <div class="fl-title"><?= e($ev['title']) ?></div>
      <div class="fl-when"><?= e(ev_when($ev)) ?></div>
      <?php if ($place !== ''): ?><div class="fl-place"><?= e($place) ?></div><?php endif; ?>
      <i class="fl-bar"></i>
      <div class="fl-cols">
        <div>
          <?php if ($fs): ?>
            <div class="fl-h"><?= e((string) ($fl['headline'] ?? '') !== '' ? $fl['headline'] : t('WIR SUCHEN DICH!')) ?></div>
            <ul class="fl-shifts">
              <?php foreach (array_slice($fs, 0, 12) as $s): $free = max(0, (int) $s['needed'] - (int) $s['approved']); ?>
                <li><b><?= $multi ? e(day_label(substr($s['start_at'], 0, 10), false)) . ' ' : '' ?><?= ftime($s['start_at']) ?>–<?= ftime($s['end_at']) ?></b> <?= e($s['position']) ?> · <span class="<?= $free ? '' : 'full' ?>"><?= e($free ? t('noch %d frei', $free) : t('voll')) ?></span></li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <?php if ($ev['meet_point']): ?><p><?= e(t('Treffpunkt')) ?>: <?= e($ev['meet_point']) ?></p><?php endif; ?>
          <?php if ($ev['dresscode']): ?><p><?= e(t('Dresscode / Mitbringen')) ?>: <?= e($ev['dresscode']) ?></p><?php endif; ?>
          <?php if (trim((string) $ev['info']) !== ''): ?><p class="fl-info"><?= nl2br(e(mb_strimwidth((string) $ev['info'], 0, 600, '…'))) ?></p><?php endif; ?>
        </div>
        <?php if (!empty($withQr)): ?><div class="fl-qr"><?= qr_svg(event_link((int) $ev['id']), 120) ?><b><?= e(t('Scannen & melden')) ?></b></div><?php endif; ?>
      </div>
    </div>
    <div class="fl-foot"><?= e(mb_strtoupper((string) ($fl['footer'] ?? '') ?: 'EVENTCREW-FAMILY')) ?><?= $contact !== '' ? ' · ' . e(t('Kontakt')) . ': ' . e($contact) : '' ?></div>
  </div>
  <div class="fl-dl">
    <span><?= e(t('Flyer (PDF)')) ?></span>
    <?php foreach (LANG_SHORT as $lk => $ls): ?><a class="btn <?= $lk === lang() ? '' : 'ghost' ?> sm" href="<?= e(url('flyer', $pdfQ + ['l' => $lk])) ?>" target="_blank" rel="noopener" title="<?= e(LANGS[$lk]) ?>"><?= lang_flag($lk) ?> <?= e($ls) ?></a><?php endforeach; ?>
  </div>
</div>
