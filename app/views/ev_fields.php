<?php
$v = $v ?? [];
$t = fn($k) => e($v[$k] ?? '');
$sd = !empty($v['start_at']) ? lu_date($v['start_at']) : ''; $st = !empty($v['start_at']) && ftime($v['start_at']) !== '00:00' ? ftime($v['start_at']) : '';
$ed = !empty($v['end_at']) ? lu_date($v['end_at']) : ''; $et = !empty($v['end_at']) ? ftime($v['end_at']) : '';
?>
<div class="f"><label>Titel *</label><input type="text" name="title" required value="<?= $t('title') ?>" placeholder="z. B. Sommerfest 2027"></div>
<div class="fr"><div class="f"><label>Datum *</label><input type="text" name="start_date" data-mask="date" inputmode="numeric" placeholder="TT.MM.JJJJ" required value="<?= e($sd) ?>"></div>
  <div class="f"><label>Beginn</label><input type="text" name="start_time" data-mask="time" inputmode="numeric" placeholder="HH:MM" value="<?= e($st) ?>"></div></div>
<div class="fr"><div class="f"><label>Ende – Datum <span class="muted" style="font-weight:400">wenn anders</span></label><input type="text" name="end_date" data-mask="date" inputmode="numeric" placeholder="TT.MM.JJJJ" value="<?= e($ed !== $sd ? $ed : '') ?>"></div>
  <div class="f"><label>Ende</label><input type="text" name="end_time" data-mask="time" inputmode="numeric" placeholder="HH:MM" value="<?= e($et) ?>"></div></div>
<div class="fr"><div class="f"><label>Ort / Location</label><input type="text" name="location" value="<?= $t('location') ?>" placeholder="z. B. Kulturhaus"></div>
  <div class="f"><label>Adresse</label><input type="text" name="address" value="<?= $t('address') ?>" placeholder="Straße, PLZ Ort"></div></div>
<div class="fr"><div class="f"><label>Treffpunkt fürs Team</label><input type="text" name="meet_point" value="<?= $t('meet_point') ?>" placeholder="z. B. Hintereingang, 17:30"></div>
  <div class="f"><label>Dresscode / Mitbringen</label><input type="text" name="dresscode" value="<?= $t('dresscode') ?>" placeholder="z. B. schwarzes Shirt"></div></div>
<div class="fr"><div class="f"><label>Kontaktperson</label><input type="text" name="contact_name" value="<?= e($v['contact_name'] ?? ($fl['contact'] ?? '')) ?>"></div>
  <div class="f"><label>Telefon Kontakt</label><input type="tel" name="contact_phone" value="<?= e($v['contact_phone'] ?? ($fl['phone'] ?? '')) ?>"></div></div>
<div class="f"><label>Infos fürs Team <span class="muted" style="font-weight:400">sieht jeder aus dem Team, kommt auf den Flyer</span></label><textarea name="info" rows="5" placeholder="Ablauf, Parken, Essen & Getränke, was wichtig ist …"><?= $t('info') ?></textarea></div>
<div class="f"><label>Bild / eigener Flyer <span class="muted" style="font-weight:400">optional, JPG/PNG/WebP</span></label><input type="file" name="image" accept="image/jpeg,image/png,image/webp">
  <?php if (!empty($v['image'])): ?><small class="muted">Aktuelles Bild ist hinterlegt. <label class="check" style="display:inline-flex"><input type="checkbox" name="remove_image" value="1"> entfernen</label></small><?php else: ?><small class="muted">Ohne Bild nutzt der Flyer das Logo.</small><?php endif; ?></div>
<div class="f"><label>Interne Notiz <span class="muted" style="font-weight:400">nur für Event-Manager</span></label><textarea name="notes" rows="2"><?= $t('notes') ?></textarea></div>
