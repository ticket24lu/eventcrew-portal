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
      <h2>Schichten & Team</h2>
      <div class="row">
        <span class="b <?= $totalNeeded && $totalFilled >= $totalNeeded ? 'ok' : 'or' ?>"><?= $totalFilled ?>/<?= $totalNeeded ?> bestätigt</span>
        <?php if ($unreleased): ?><form method="post" class="inline"><?= csrf_field() ?><button class="btn ghost sm" name="a" value="release_all">Alle freigeben</button></form><?php endif; ?>
      </div>
    </div>

    <?php if (!$shifts): ?><div class="empty"><b>Noch keine Schichten</b>Lege rechts fest, wie viele Leute du wann und wofür brauchst.</div><?php endif; ?>

    <?php foreach ($byDay as $day => $dayShifts): ?>
    <?php if ($multi): $dn = array_sum(array_column($dayShifts, 'needed')); $df = array_sum(array_column($dayShifts, 'approved')); ?>
      <div class="dayh"><b><?= e(day_label($day)) ?></b><span class="b <?= $dn && $df >= $dn ? 'ok' : '' ?>"><?= $dayShifts ? $df . '/' . $dn . ' bestätigt' : 'noch keine Schichten' ?></span>
        <a class="btn ghost sm" href="<?= e(url('event', ['id' => $ev['id'], 'day' => $day])) ?>#form">+ Schicht an diesem Tag</a></div>
    <?php endif; ?>
    <?php foreach ($dayShifts as $s): $list = $people[$s['id']] ?? []; $free = $s['needed'] - $s['approved']; ?>
      <div class="shift" id="s<?= (int) $s['id'] ?>">
        <div class="shift-h">
          <span class="time"><?= $multi ? '' : date('d.m.', strtotime($s['start_at'])) . ' · ' ?><?= ftime($s['start_at']) ?>–<?= ftime($s['end_at']) ?></span>
          <div style="flex:1;min-width:150px">
            <b><?= e($s['position']) ?></b><br>
            <?= $s['released'] ? '<span class="b ok">Freigegeben</span>' : '<span class="b">Entwurf – fürs Team unsichtbar</span>' ?>
            <span class="b <?= $free <= 0 ? 'ok' : 'warn' ?>"><?= (int) $s['approved'] ?>/<?= (int) $s['needed'] ?> bestätigt</span>
            <?= $s['pending'] ? '<span class="b or">' . (int) $s['pending'] . ' Anfragen</span>' : '' ?>
            <?php if ($s['notes']): ?><br><small><?= e($s['notes']) ?></small><?php endif; ?>
          </div>
          <div class="row">
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="a" value="shift_release"><input type="hidden" name="shift_id" value="<?= (int) $s['id'] ?>"><input type="hidden" name="v" value="<?= $s['released'] ? 0 : 1 ?>">
              <button class="btn sm <?= $s['released'] ? 'ghost' : '' ?>"><?= $s['released'] ? 'Zurückziehen' : 'Freigeben' ?></button></form>
            <a class="btn ghost sm" href="<?= e(url('event', ['id' => $ev['id'], 'edit' => $s['id']])) ?>#form">Bearbeiten</a>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="a" value="shift_delete"><input type="hidden" name="shift_id" value="<?= (int) $s['id'] ?>">
              <button class="btn bad sm" data-confirm="Schicht wirklich löschen? Alle Meldungen dazu werden entfernt.">Löschen</button></form>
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
                  <button class="btn ok sm" name="a" value="approve">✓ Bestätigen</button><button class="btn bad sm" name="a" value="reject">Ablehnen</button>
                <?php elseif ($a['status'] === 'approved'): ?>
                  <button class="btn ghost sm" name="a" value="remove" data-confirm="<?= e($a['name']) ?> aus der Schicht nehmen?">Entfernen</button>
                <?php elseif ($a['status'] === 'withdrawn'): ?>
                  <button class="btn ghost sm" name="a" value="approve">Wieder einplanen</button>
                <?php endif; ?>
              </form>
            </div>
          <?php endforeach; ?>
          <form method="post" class="row" style="margin-top:4px"><?= csrf_field() ?><input type="hidden" name="a" value="assign"><input type="hidden" name="shift_id" value="<?= (int) $s['id'] ?>">
            <select name="user_id" style="max-width:260px;padding:7px 10px" required><option value="">+ Person direkt einteilen…</option>
              <?php foreach ($staff as $st): ?><option value="<?= (int) $st['id'] ?>"><?= e($st['name']) ?></option><?php endforeach; ?></select>
            <button class="btn dark sm">Einteilen</button>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php endforeach; ?>
  </div>

  <div class="card">
    <h2>Event-Infos bearbeiten</h2>
    <form method="post" enctype="multipart/form-data">
      <?= csrf_field() ?><input type="hidden" name="a" value="event_save">
      <?php $v = $ev; require APP_DIR . '/views/ev_fields.php'; ?>
      <div class="f"><label class="check"><input type="checkbox" name="hidden" value="1" <?= $ev['status'] !== 'active' ? 'checked' : '' ?>> Event verstecken (das Team sieht es nicht)</label></div>
      <div class="row"><button class="btn">Speichern</button><span class="sp"></span>
        <button class="btn bad sm" name="a" value="event_delete" formnovalidate data-confirm="Event mit allen Schichten und Meldungen löschen?">Event löschen</button></div>
    </form>
  </div>
</div>

<div>
  <div class="card mat">
    <h3>Flyer & Team-Plan</h3>
    <div class="matgrid">
      <a class="btn" href="<?= e(url('flyer', ['id' => $ev['id']])) ?>" target="_blank" rel="noopener">Flyer (PDF)</a>
      <a class="btn ghost" href="<?= e(url('flyer', ['id' => $ev['id'], 'dl' => 1])) ?>">Herunterladen</a>
      <a class="btn" href="<?= e(url('plan', ['id' => $ev['id']])) ?>" target="_blank" rel="noopener">Team-Plan (PDF)</a>
      <a class="btn ghost" href="<?= e(url('plan', ['id' => $ev['id'], 'dl' => 1])) ?>">Herunterladen</a>
    </div>
    <p class="muted" style="font-size:13px;margin:10px 0 0">Der Flyer zeigt nur freigegebene Schichten mit den aktuell freien Plätzen. Der Team-Plan listet bestätigte und angefragte Leute mit Handynummer.</p>
  </div>

  <div class="card">
    <h3>Leute einladen</h3>
    <div class="qrbox"><?= qr_svg(event_link((int) $ev['id']), 140) ?>
      <div><small class="muted">QR-Code und Link führen zu dieser Event-Seite. Wer noch nicht angemeldet ist, landet beim Login.</small><br>
        <a class="btn ghost sm" href="<?= e(url('qr', ['id' => $ev['id'], 'dl' => 1])) ?>" style="margin-top:6px">QR als Bild</a></div></div>
    <div class="f" style="margin-top:12px"><label>Text zum Teilen (WhatsApp, Facebook …)</label><textarea id="shareText" rows="9" readonly><?= e($share) ?></textarea></div>
    <div class="row"><button class="btn dark sm" type="button" data-copy="#shareText">Text kopieren</button>
      <a class="btn ghost sm" href="https://wa.me/?text=<?= e(rawurlencode($share)) ?>" target="_blank" rel="noopener">In WhatsApp öffnen</a></div>
    <form method="post" style="margin-top:12px"><?= csrf_field() ?>
      <button class="btn ghost sm" name="a" value="notify" <?= $shifts ? '' : 'disabled' ?> data-confirm="Allen aus dem Team eine Mail mit den offenen Schichten schicken?">✉ Ganzes Team per Mail informieren</button></form>
  </div>

  <div class="card" id="form">
    <h3><?= $edit ? 'Schicht bearbeiten' : 'Schicht anlegen' ?></h3>
    <form method="post" action="<?= e(url('event', ['id' => $ev['id']])) ?>">
      <?= csrf_field() ?><input type="hidden" name="a" value="shift_save"><input type="hidden" name="shift_id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <div class="f"><label>Bereich / Aufgabe</label><input type="text" name="position" list="positions" required placeholder="z. B. Bar, Kasse, Einlass, Aufbau" value="<?= e($edit['position'] ?? '') ?>">
        <datalist id="positions"><?php foreach (array_unique(array_merge($positions, ['Bar', 'Kasse', 'Einlass', 'Garderobe', 'Security', 'Aufbau', 'Abbau', 'Küche', 'Runner'])) as $pos): ?><option value="<?= e($pos) ?>"><?php endforeach; ?></datalist></div>
      <?php if ($multi): ?>
      <div class="f"><label>Tag</label><select name="day" required>
        <?php foreach ($evDays as $d): ?><option value="<?= e($d) ?>" <?= $d === $defDay ? 'selected' : '' ?>><?= e(day_label($d)) ?></option><?php endforeach; ?>
        <?php if (!in_array($defDay, $evDays, true)): ?><option value="<?= e($defDay) ?>" selected><?= e(day_label($defDay)) ?> (außerhalb)</option><?php endif; ?>
      </select></div>
      <?php else: ?>
      <div class="f"><label>Datum</label><input type="text" name="day" data-mask="date" inputmode="numeric" placeholder="TT.MM.JJJJ" required value="<?= e(lu_date($defDay)) ?>"></div>
      <?php endif; ?>
      <?php if (!$edit && $multi): ?><label class="check" style="margin:-4px 0 14px"><input type="checkbox" name="all_days" value="1"> Gleiche Schicht an allen <?= count($evDays) ?> Tagen anlegen</label><?php endif; ?>
      <div class="fr">
        <div class="f"><label>Von</label><input type="text" name="start" data-mask="time" inputmode="numeric" placeholder="HH:MM" required value="<?= e($edit ? ftime($edit['start_at']) : ($ev['start_at'] && ftime($ev['start_at']) !== '00:00' ? date('H:i', strtotime($ev['start_at']) - 3600) : '18:00')) ?>"></div>
        <div class="f"><label>Bis</label><input type="text" name="end" data-mask="time" inputmode="numeric" placeholder="HH:MM" required value="<?= e($edit ? ftime($edit['end_at']) : ($ev['end_at'] ? ftime($ev['end_at']) : '02:00')) ?>"></div>
      </div>
      <div class="f"><label>Anzahl Personen</label><input type="number" name="needed" min="1" max="500" required value="<?= (int) ($edit['needed'] ?? 2) ?>"></div>
      <div class="f"><label>Hinweis zur Schicht</label><textarea name="notes" rows="2" placeholder="z. B. Kassenschulung um 17 Uhr"><?= e($edit['notes'] ?? '') ?></textarea></div>
      <div class="f"><label class="check"><input type="checkbox" name="released" value="1" <?= !$edit || $edit['released'] ? 'checked' : '' ?>> Sofort freigeben (Team kann sich melden)</label>
        <label class="check"><input type="checkbox" name="notify" value="1"> Team per Mail informieren</label></div>
      <div class="row"><button class="btn"><?= $edit ? 'Speichern' : '+ Schicht anlegen' ?></button>
        <?php if ($edit): ?><a class="btn ghost" href="<?= e(url('event', ['id' => $ev['id']])) ?>">Abbrechen</a><?php endif; ?></div>
      <p class="muted" style="font-size:13px;margin-bottom:0">Endet die Schicht nach Mitternacht, wird automatisch der Folgetag genommen.</p>
    </form>
  </div>
</div>
</div>
