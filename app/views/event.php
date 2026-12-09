<?php
$defDay = $edit ? substr($edit['start_at'], 0, 10) : (preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($_GET['day'] ?? '')) ? $_GET['day'] : substr((string) ($ev['start_at'] ?: date('Y-m-d')), 0, 10));
$totalNeeded = array_sum(array_column($shifts, 'needed')); $totalFilled = array_sum(array_column($shifts, 'approved'));
$unreleased = count(array_filter($shifts, fn($s) => !$s['released']));
$fl = (array) cfg('flyer', []);
$evDays = event_days($ev); $multi = count($evDays) > 1;
$byDay = []; foreach ($shifts as $s) { $byDay[substr($s['start_at'], 0, 10)][] = $s; }
if ($multi) { foreach ($evDays as $d) { $byDay[$d] ??= []; } ksort($byDay); }
?>
<div class="grid ev-grid" style="align-items:start">
<div>
  <div class="card">
    <div class="card-h">
      <h2><?= e(t('Schichten & Team')) ?></h2>
      <div class="row">
        <span class="b <?= $totalNeeded && $totalFilled >= $totalNeeded ? 'ok' : 'or' ?>"><?= $totalFilled ?>/<?= $totalNeeded ?> <?= e(t('bestätigt')) ?></span>
        <?php if ($unreleased): ?><form method="post" class="inline"><?= csrf_field() ?><button class="btn ghost sm" name="a" value="release_all"><?= e(t('Alle freigeben')) ?></button></form><?php endif; ?>
      </div>
    </div>

    <?php if (!$shifts): ?><div class="empty"><b><?= e(t('Noch keine Schichten')) ?></b><?= e(t('Lege rechts fest, wie viele Leute du wann und wofür brauchst.')) ?></div><?php endif; ?>

    <?php foreach ($byDay as $day => $dayShifts): ?>
    <?php if ($multi): $dn = array_sum(array_column($dayShifts, 'needed')); $df = array_sum(array_column($dayShifts, 'approved')); ?>
      <div class="dayh"><b><?= e(day_label($day)) ?></b><span class="b <?= $dn && $df >= $dn ? 'ok' : '' ?>"><?= e($dayShifts ? $df . '/' . $dn . ' ' . t('bestätigt') : t('noch keine Schichten')) ?></span>
        <a class="btn ghost sm" href="<?= e(url('event', ['id' => $ev['id'], 'day' => $day])) ?>#form">+ <?= e(t('Schicht an diesem Tag')) ?></a></div>
    <?php endif; ?>
    <?php foreach ($dayShifts as $s): $list = $people[$s['id']] ?? []; $free = $s['needed'] - $s['approved']; ?>
      <div class="shift" id="s<?= (int) $s['id'] ?>">
        <div class="shift-h">
          <span class="time"><?= $multi ? '' : date('d.m.', strtotime($s['start_at'])) . ' · ' ?><?= ftime($s['start_at']) ?>–<?= ftime($s['end_at']) ?></span>
          <div style="flex:1;min-width:150px">
            <b><?= e($s['position']) ?></b><br>
            <?= $s['released'] ? '<span class="b ok">' . e(t('Freigegeben')) . '</span>' : '<span class="b">' . e(t('Entwurf – fürs Team unsichtbar')) . '</span>' ?>
            <span class="b <?= $free <= 0 ? 'ok' : 'warn' ?>"><?= (int) $s['approved'] ?>/<?= (int) $s['needed'] ?> <?= e(t('bestätigt')) ?></span>
            <?= $s['pending'] ? '<span class="b or">' . e(t('%d Anfragen', (int) $s['pending'])) . '</span>' : '' ?>
            <?php if ($s['notes']): ?><br><small><?= e($s['notes']) ?></small><?php endif; ?>
          </div>
          <div class="row">
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="a" value="shift_release"><input type="hidden" name="shift_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="v" value="<?= $s['released'] ? 0 : 1 ?>">
              <button class="btn sm <?= $s['released'] ? 'ghost' : '' ?>"><?= e($s['released'] ? t('Zurückziehen') : t('Freigeben')) ?></button></form>
            <a class="btn ghost sm" href="<?= e(url('event', ['id' => $ev['id'], 'edit' => $s['id']])) ?>#form"><?= e(t('Bearbeiten')) ?></a>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="a" value="shift_delete"><input type="hidden" name="shift_id" value="<?= (int) $s['id'] ?>">
              <button class="btn bad sm" data-confirm="<?= e(t('Schicht wirklich löschen? Alle Meldungen dazu werden entfernt.')) ?>"><?= e(t('Löschen')) ?></button></form>
          </div>
        </div>

        <div class="people">
          <?php foreach ($list as $a): ?>
            <div class="person" style="<?= $a['status'] === 'withdrawn' ? 'opacity:.55' : '' ?>">
              <span class="av"><?= initials($a['name']) ?></span>
              <div style="flex:1;min-width:0"><span class="n"><?= e($a['name']) ?></span> <?= status_badge($a['status']) ?>
                <br><small><?= e($a['phone'] ?: $a['email']) ?><?= $a['note'] ? ' · „' . e($a['note']) . '“' : '' ?></small></div>
              <form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="aid" value="<?= (int) $a['id'] ?>">
                <?php if ($a['status'] === 'pending'): ?>
                  <button class="btn ok sm" name="a" value="approve">✓ <?= e(t('Bestätigen')) ?></button><button class="btn bad sm" name="a" value="reject"><?= e(t('Ablehnen')) ?></button>
                <?php elseif ($a['status'] === 'approved'): ?>
                  <button class="btn ghost sm" name="a" value="remove" data-confirm="<?= e(t('%s aus der Schicht nehmen?', $a['name'])) ?>"><?= e(t('Entfernen')) ?></button>
                <?php elseif ($a['status'] === 'withdrawn'): ?>
                  <button class="btn ghost sm" name="a" value="approve"><?= e(t('Wieder einplanen')) ?></button>
                <?php endif; ?>
              </form>
            </div>
          <?php endforeach; ?>
          <form method="post" class="row" style="margin-top:4px"><?= csrf_field() ?><input type="hidden" name="a" value="assign"><input type="hidden" name="shift_id" value="<?= (int) $s['id'] ?>">
            <select name="user_id" style="max-width:260px;padding:7px 10px" required><option value="">+ <?= e(t('Person direkt einteilen…')) ?></option>
              <?php foreach ($staff as $st): ?><option value="<?= (int) $st['id'] ?>"><?= e($st['name']) ?></option><?php endforeach; ?></select>
            <button class="btn dark sm"><?= e(t('Einteilen')) ?></button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h2><?= e(t('Event-Infos bearbeiten')) ?></h2>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="a" value="event_save">
      <?php $v = $ev; require APP_DIR . '/views/ev_fields.php'; ?>
      <div class="f"><label class="check"><input type="checkbox" name="hidden" value="1" <?= $ev['status'] !== 'active' ? 'checked' : '' ?>> <?= e(t('Event verstecken (das Team sieht es nicht)')) ?></label></div>
      <div class="row"><button class="btn"><?= e(t('Speichern')) ?></button><span class="sp"></span>
        <button class="btn bad sm" name="a" value="event_delete" formnovalidate data-confirm="<?= e(t('Event mit allen Schichten und Meldungen löschen?')) ?>"><?= e(t('Event löschen')) ?></button></div>
    </form>
  </div>
</div>

<div>
  <div class="card mat">
    <h3><?= e(t('Flyer & Team-Plan')) ?></h3>
    <?php foreach (['flyer' => t('Flyer (PDF)'), 'plan' => t('Team-Plan (PDF)')] as $kind => $label): ?>
      <div class="matrow"><b><?= e($label) ?></b>
        <?php foreach (LANG_SHORT as $lk => $ls): ?><a class="btn <?= $lk === lang() ? '' : 'ghost' ?> sm" href="<?= e(url($kind, ['id' => $ev['id'], 'l' => $lk])) ?>" target="_blank" rel="noopener" title="<?= e(LANGS[$lk]) ?>"><?= e($ls) ?></a><?php endforeach; ?>
        <a class="btn ghost sm" href="<?= e(url($kind, ['id' => $ev['id'], 'dl' => 1])) ?>" title="<?= e(t('Herunterladen')) ?>">⬇</a>
      </div>
    <?php endforeach; ?>
    <details class="fl-prev"><summary><?= e(t('Flyer ansehen')) ?></summary><?php $fs = array_values(array_filter($shifts, fn($x) => $x['released'])); $withQr = true; $fk = ''; require APP_DIR . '/views/flyer_card.php'; ?></details>
    <p class="muted" style="font-size:13px;margin:10px 0 0"><?= e(t('Der Flyer zeigt nur freigegebene Schichten mit den aktuell freien Plätzen. Der Team-Plan listet bestätigte und angefragte Leute mit Handynummer.')) ?></p>
  </div>

  <div class="card">
    <h3><?= e(t('Leute einladen')) ?></h3>
    <div class="qrbox"><?= qr_svg(event_link((int) $ev['id']), 140) ?>
      <div><small class="muted"><?= e(t('QR-Code und Link führen zu dieser Event-Seite.')) ?></small><br>
        <div class="row" style="margin-top:6px"><a class="btn ghost sm" href="<?= e(url('qr', ['id' => $ev['id'], 'dl' => 1])) ?>"><?= e(t('QR als Bild')) ?></a>
          <form method="post" class="inline"><?= csrf_field() ?><button class="btn ghost sm" name="a" value="new_key" data-confirm="<?= e(t('Neuen Link erzeugen? Der alte Link und alte Flyer funktionieren dann nicht mehr.')) ?>"><?= e(t('Neuer Link')) ?></button></form></div></div></div>
    <?php if (self_register_on()): ?><p class="flash ok" style="font-size:13.5px;margin:12px 0 0"><?= e(t('Wer über diesen QR-Code oder Link kommt und noch kein Konto hat, kann sich direkt selbst registrieren und eine Schicht wählen.')) ?></p><?php endif; ?>
    <div class="f" style="margin-top:12px"><label><?= e(t('Text zum Teilen (WhatsApp, Facebook …)')) ?></label><textarea id="shareText" rows="9" readonly><?= e($share) ?></textarea></div>
    <div class="row"><button class="btn dark sm" type="button" data-copy="#shareText" data-done="<?= e(t('Kopiert ✓')) ?>"><?= e(t('Text kopieren')) ?></button>
      <a class="btn ghost sm" href="https://wa.me/?text=<?= e(rawurlencode($share)) ?>" target="_blank" rel="noopener"><?= e(t('In WhatsApp öffnen')) ?></a></div>
    <form method="post" style="margin-top:12px"><?= csrf_field() ?>
      <button class="btn ghost sm" name="a" value="notify" <?= $shifts ? '' : 'disabled' ?> data-confirm="<?= e(t('Allen aus dem Team eine Mail mit den offenen Schichten schicken?')) ?>">✉ <?= e(t('Ganzes Team per Mail informieren')) ?></button></form>
  </div>

  <div class="card" id="form">
    <h3><?= e($edit ? t('Schicht bearbeiten') : t('Schicht anlegen')) ?></h3>
    <form method="post" action="<?= e(url('event', ['id' => $ev['id']])) ?>">
      <?= csrf_field() ?><input type="hidden" name="a" value="shift_save"><input type="hidden" name="shift_id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <div class="f"><label><?= e(t('Bereich / Aufgabe')) ?></label><input type="text" name="position" list="positions" required placeholder="<?= e(t('z. B. Bar, Kasse, Einlass, Aufbau')) ?>" value="<?= e($edit['position'] ?? '') ?>">
        <datalist id="positions"><?php foreach (array_unique(array_merge($positions, array_map('t', ['Bar', 'Kasse', 'Einlass', 'Garderobe', 'Security', 'Aufbau', 'Abbau', 'Küche', 'Runner']))) as $pos): ?><option value="<?= e($pos) ?>"><?php endforeach; ?></datalist></div>
      <?php if ($multi): ?>
      <div class="f"><label><?= e(t('Tag')) ?></label><select name="day" required>
        <?php foreach ($evDays as $d): ?><option value="<?= e($d) ?>" <?= $d === $defDay ? 'selected' : '' ?>><?= e(day_label($d)) ?></option><?php endforeach; ?>
        <?php if (!in_array($defDay, $evDays, true)): ?><option value="<?= e($defDay) ?>" selected><?= e(day_label($defDay)) ?> (<?= e(t('außerhalb')) ?>)</option><?php endif; ?>
      </select></div>
      <?php else: ?>
      <div class="f"><label><?= e(t('Datum')) ?></label><input type="text" name="day" data-mask="date" inputmode="numeric" placeholder="<?= e(t('TT.MM.JJJJ')) ?>" required value="<?= e(lu_date($defDay)) ?>"></div>
      <?php endif; ?>
      <?php if (!$edit && $multi): ?><label class="check" style="margin:-4px 0 14px"><input type="checkbox" name="all_days" value="1"> <?= e(t('Gleiche Schicht an allen %d Tagen anlegen', count($evDays))) ?></label><?php endif; ?>
      <div class="fr">
        <div class="f"><label><?= e(t('Von')) ?></label><input type="text" name="start" data-mask="time" inputmode="numeric" placeholder="HH:MM" required value="<?= e($edit ? ftime($edit['start_at']) : ($ev['start_at'] && ftime($ev['start_at']) !== '00:00' ? date('H:i', strtotime($ev['start_at']) - 3600) : '18:00')) ?>"></div>
        <div class="f"><label><?= e(t('Bis')) ?></label><input type="text" name="end" data-mask="time" inputmode="numeric" placeholder="HH:MM" required value="<?= e($edit ? ftime($edit['end_at']) : ($ev['end_at'] ? ftime($ev['end_at']) : '02:00')) ?>"></div>
      </div>
      <div class="f"><label><?= e(t('Anzahl Personen')) ?></label><input type="number" name="needed" min="1" max="500" required value="<?= (int) ($edit['needed'] ?? 2) ?>"></div>
      <div class="f"><label><?= e(t('Hinweis zur Schicht')) ?></label><textarea name="notes" rows="2" placeholder="<?= e(t('z. B. Kassenschulung um 17 Uhr')) ?>"><?= e($edit['notes'] ?? '') ?></textarea></div>
      <div class="f"><label class="check"><input type="checkbox" name="released" value="1" <?= !$edit || $edit['released'] ? 'checked' : '' ?>> <?= e(t('Sofort freigeben (Team kann sich melden)')) ?></label>
        <label class="check"><input type="checkbox" name="notify" value="1"> <?= e(t('Team per Mail informieren')) ?></label></div>
      <div class="row"><button class="btn"><?= e($edit ? t('Speichern') : '+ ' . t('Schicht anlegen')) ?></button>
        <?php if ($edit): ?><a class="btn ghost" href="<?= e(url('event', ['id' => $ev['id']])) ?>"><?= e(t('Abbrechen')) ?></a><?php endif; ?></div>
      <p class="muted" style="font-size:13px;margin-bottom:0"><?= e(t('Endet die Schicht nach Mitternacht, wird automatisch der Folgetag genommen.')) ?></p>
    </form>
  </div>
</div>
</div>
