<?php
$v = $v ?? [];
$t = fn($k) => e($v[$k] ?? '');
$sd = !empty($v['start_at']) ? lu_date($v['start_at']) : ''; $st = !empty($v['start_at']) && ftime($v['start_at']) !== '00:00' ? ftime($v['start_at']) : '';
$et = !empty($v['end_at']) ? ftime($v['end_at']) : '';
$days = !empty($v['start_at']) ? event_days($v) : []; $multi = count($days) > 1; $lastDay = $multi ? lu_date(end($days)) : '';
// Ort: neues Event -> Standard-Ort; bestehendes -> passender gespeicherter Ort, sonst "neu"
$locs = db_all('SELECT * FROM locations ORDER BY is_default DESC, name');
$selLoc = 'new';
if (empty($v['id'])) { foreach ($locs as $l) { if ($l['is_default']) { $selLoc = (string) $l['id']; } } }
else { foreach ($locs as $l) { if ($l['name'] === ($v['location'] ?? '') && $l['address'] === ($v['address'] ?? '')) { $selLoc = (string) $l['id']; } } }
?>
<div class="f"><label><?= e(t('Titel')) ?> *</label><input type="text" name="title" required value="<?= $t('title') ?>" placeholder="<?= e(t('z. B. Sommerfest 2027')) ?>"></div>
<div class="fr"><div class="f"><label><?= e(t('Erster Tag')) ?> *</label><input type="text" name="start_date" data-mask="date" inputmode="numeric" placeholder="<?= e(t('TT.MM.JJJJ')) ?>" required value="<?= e($sd) ?>"></div>
  <div class="f"><label><?= e(t('Beginn')) ?></label><input type="text" name="start_time" data-mask="time" inputmode="numeric" placeholder="HH:MM" value="<?= e($st) ?>"></div></div>
<div class="fr"><div class="f"><label><?= e(t('Letzter Tag')) ?> <span class="muted" style="font-weight:400"><?= e(t('nur bei mehreren Tagen')) ?></span></label><input type="text" name="end_date" data-mask="date" inputmode="numeric" placeholder="<?= e(t('TT.MM.JJJJ')) ?>" value="<?= e($multi ? $lastDay : '') ?>"></div>
  <div class="f"><label><?= e(t('Ende')) ?></label><input type="text" name="end_time" data-mask="time" inputmode="numeric" placeholder="HH:MM" value="<?= e($et !== '23:59' ? $et : '') ?>"></div></div>
<small class="muted" style="display:block;margin:-6px 0 14px"><?= e(t('Mehrtägig: ersten und letzten Tag eintragen – die Schichten legst du dann pro Tag an. Endet ein Abend nach Mitternacht (z. B. 18:00–02:00), einfach nur „Ende“ ausfüllen.')) ?></small>
<div class="f"><label><?= e(t('Ort')) ?></label>
  <select name="location_id" data-locsel>
    <?php foreach ($locs as $l): ?><option value="<?= (int) $l['id'] ?>" data-addr="<?= e($l['address']) ?>" <?= $selLoc === (string) $l['id'] ? 'selected' : '' ?>><?= e($l['name']) ?><?= $l['is_default'] ? ' (' . e(t('Standard')) . ')' : '' ?></option><?php endforeach; ?>
    <option value="new" <?= $selLoc === 'new' ? 'selected' : '' ?>>+ <?= e(t('Anderer / neuer Ort …')) ?></option>
  </select>
  <small class="muted" data-locaddr></small>
</div>
<div class="locnew" data-locnew>
  <div class="fr"><div class="f"><label><?= e(t('Name des Orts')) ?></label><input type="text" name="location" value="<?= $t('location') ?>" placeholder="<?= e(t('z. B. Kulturhaus')) ?>"></div>
    <div class="f"><label><?= e(t('Adresse')) ?></label><input type="text" name="address" value="<?= $t('address') ?>" placeholder="<?= e(t('Straße, PLZ Ort')) ?>"></div></div>
  <div class="f"><label><?= e(t('Webseite')) ?> <span class="muted" style="font-weight:400"><?= e(t('optional')) ?></span></label><input type="url" name="location_url" value="<?= $t('location_url') ?>" placeholder="https://…"></div>
  <label class="check" style="margin:-4px 0 14px"><input type="checkbox" name="save_location" value="1" checked> <?= e(t('Diesen Ort für später speichern')) ?></label>
</div>
<div class="fr"><div class="f"><label><?= e(t('Treffpunkt fürs Team')) ?></label><input type="text" name="meet_point" value="<?= $t('meet_point') ?>" placeholder="<?= e(t('z. B. Hintereingang, 17:30')) ?>"></div>
  <div class="f"><label><?= e(t('Dresscode / Mitbringen')) ?></label><input type="text" name="dresscode" value="<?= $t('dresscode') ?>" placeholder="<?= e(t('z. B. schwarzes Shirt')) ?>"></div></div>
<div class="fr"><div class="f"><label><?= e(t('Kontaktperson')) ?></label><input type="text" name="contact_name" value="<?= e($v['contact_name'] ?? ($fl['contact'] ?? '')) ?>"></div>
  <div class="f"><label><?= e(t('Telefon Kontakt')) ?></label><input type="tel" name="contact_phone" value="<?= e($v['contact_phone'] ?? ($fl['phone'] ?? '')) ?>"></div></div>
<div class="f"><label><?= e(t('Infos fürs Team')) ?> <span class="muted" style="font-weight:400"><?= e(t('sieht jeder aus dem Team, kommt auf den Flyer')) ?></span></label><textarea name="info" rows="5" placeholder="<?= e(t('Ablauf, Parken, Essen & Getränke, was wichtig ist …')) ?>"><?= $t('info') ?></textarea></div>
<div class="f"><label><?= e(t('Bild / eigener Flyer')) ?> <span class="muted" style="font-weight:400"><?= e(t('optional')) ?>, JPG/PNG/WebP</span></label><input type="file" name="image" accept="image/jpeg,image/png,image/webp">
  <?php if (!empty($v['image'])): ?><small class="muted"><?= e(t('Aktuelles Bild ist hinterlegt.')) ?> <label class="check" style="display:inline-flex"><input type="checkbox" name="remove_image" value="1"> <?= e(t('entfernen')) ?></label></small><?php else: ?><small class="muted"><?= e(t('Ohne Bild nutzt der Flyer das Logo.')) ?></small><?php endif; ?></div>
<div class="f"><label><?= e(t('Interne Notiz')) ?> <span class="muted" style="font-weight:400"><?= e(t('nur für Event-Manager')) ?></span></label><textarea name="notes" rows="2"><?= $t('notes') ?></textarea></div>
