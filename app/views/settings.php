<?php
$tabs = ['allgemein' => 'Allgemein', 'orte' => 'Orte', 'email' => 'E-Mail (Microsoft 365)', 'flyer' => 'Flyer', 'updates' => 'Updates'];
$g = graph_cfg(); $graw = (array) (cfg_raw('graph') ?? []);
$hasSecret = !empty($g['client_secret']);
$cronUrl = base_url() . '/index.php?p=cron&key=' . cfg('cron_key');
$fl = (array) cfg('flyer', []);
?>
<div class="card" style="padding:8px">
  <div class="row" style="gap:4px">
    <?php foreach ($tabs as $k => $l): ?><a class="btn <?= $tab === $k ? 'dark' : 'ghost' ?> sm" href="<?= e(url('settings', ['tab' => $k])) ?>"><?= e($l) ?></a><?php endforeach; ?>
  </div>
</div>

<?php if ($tab === 'allgemein'): ?>
<div class="grid g2" style="align-items:start">
  <div class="card">
    <h2>Allgemein</h2>
    <form method="post" action="<?= e(url('settings', ['tab' => 'allgemein'])) ?>">
      <?= csrf_field() ?><input type="hidden" name="a" value="general">
      <div class="f"><label>Name des Portals</label><input type="text" name="app_name" value="<?= e(cfg('app_name')) ?>"></div>
      <div class="f"><label>Adresse des Portals</label><input type="url" name="base_url" value="<?= e(cfg('base_url', '') ?: base_url()) ?>">
        <small class="muted">Wird für Links in E-Mails und für den QR-Code auf dem Flyer gebraucht, z. B. https://team.eventcrew-family.lu</small></div>
      <button class="btn">Speichern</button>
    </form>
  </div>
  <div class="card">
    <h2>Cronjob</h2>
    <p class="muted" style="font-size:14px;margin-top:0">Für automatische Updates beim Hoster einen Cronjob anlegen, der diese Adresse einmal pro Stunde aufruft:</p>
    <input type="text" readonly value="<?= e($cronUrl) ?>" onclick="this.select()" style="font-family:monospace;font-size:12.5px">
    <p class="muted" style="font-size:13px">oder mit Shell: <code style="word-break:break-all">php <?= e(dirname(APP_DIR)) ?>/cron/cron.php</code></p>
    <form method="post" action="<?= e(url('settings', ['tab' => 'allgemein'])) ?>"><?= csrf_field() ?><button class="btn ghost sm" name="a" value="cron_regen" data-confirm="Neuen Cron-Link erzeugen? Der alte funktioniert dann nicht mehr.">Neuen Cron-Link erzeugen</button></form>
  </div>
</div>

<?php elseif ($tab === 'orte'):
  $editLoc = isset($_GET['loc']) ? db_one('SELECT * FROM locations WHERE id = ?', [(int) $_GET['loc']]) : null; ?>
<div class="grid side-grid" style="align-items:start">
  <div class="card">
    <div class="card-h"><h2>Gespeicherte Orte</h2><span class="b"><?= count($locations) ?></span></div>
    <p class="muted" style="margin-top:0;font-size:14px">Der Standard-Ort ist bei neuen Events schon ausgewählt. Neue Orte kannst du hier oder direkt beim Anlegen eines Events speichern.</p>
    <?php if (!$locations): ?><div class="empty"><b>Noch keine Orte</b>Rechts den ersten Ort anlegen.</div><?php endif; ?>
    <?php foreach ($locations as $l): ?>
      <div class="person" style="margin-bottom:6px">
        <div style="flex:1;min-width:0"><span class="n"><?= e($l['name']) ?></span> <?= $l['is_default'] ? '<span class="b ok">Standard</span>' : '' ?>
          <br><small><?= e($l['address'] ?: 'ohne Adresse') ?><?php if ($l['url']): ?> · <a href="<?= e($l['url']) ?>" target="_blank" rel="noopener">Webseite ↗</a><?php endif; ?></small></div>
        <form method="post" action="<?= e(url('settings', ['tab' => 'orte'])) ?>" class="row"><?= csrf_field() ?><input type="hidden" name="loc_id" value="<?= (int) $l['id'] ?>">
          <?php if (!$l['is_default']): ?><button class="btn ghost sm" name="a" value="loc_default">Als Standard</button><?php endif; ?>
          <a class="btn ghost sm" href="<?= e(url('settings', ['tab' => 'orte', 'loc' => $l['id']])) ?>">Bearbeiten</a>
          <button class="btn bad sm" name="a" value="loc_delete" data-confirm="Ort „<?= e($l['name']) ?>“ löschen? Bestehende Events behalten ihre Adresse.">Löschen</button>
        </form>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="card">
    <h3><?= $editLoc ? 'Ort bearbeiten' : 'Neuen Ort hinzufügen' ?></h3>
    <form method="post" action="<?= e(url('settings', ['tab' => 'orte'])) ?>">
      <?= csrf_field() ?><input type="hidden" name="a" value="loc_save"><input type="hidden" name="loc_id" value="<?= (int) ($editLoc['id'] ?? 0) ?>">
      <div class="f"><label>Name</label><input type="text" name="name" required value="<?= e($editLoc['name'] ?? '') ?>" placeholder="z. B. Patinoire Kockelscheuer"></div>
      <div class="f"><label>Adresse</label><input type="text" name="address" value="<?= e($editLoc['address'] ?? '') ?>" placeholder="Straße, PLZ Ort"></div>
      <div class="f"><label>Webseite <span class="muted" style="font-weight:400">optional</span></label><input type="url" name="url" value="<?= e($editLoc['url'] ?? '') ?>" placeholder="https://…"></div>
      <div class="f"><label class="check"><input type="checkbox" name="is_default" value="1" <?= !empty($editLoc['is_default']) ? 'checked' : '' ?>> Standard-Ort für neue Events</label></div>
      <div class="row"><button class="btn"><?= $editLoc ? 'Speichern' : '+ Ort hinzufügen' ?></button>
        <?php if ($editLoc): ?><a class="btn ghost" href="<?= e(url('settings', ['tab' => 'orte'])) ?>">Abbrechen</a><?php endif; ?></div>
      <p class="muted" style="font-size:13px;margin-bottom:0">Änderungen gelten für neue Events. Bestehende Events behalten ihre Adresse, bis du dort den Ort neu auswählst.</p>
    </form>
  </div>
</div>

<?php elseif ($tab === 'email'): ?>
<div class="grid g2" style="align-items:start">
  <div class="card">
    <h2>E-Mail über Microsoft 365</h2>
    <p style="font-size:14px;margin-top:0">Status: <?= mail_enabled() ? '<span class="b ok">aktiv</span>' . (!empty($g['mock']) ? ' <span class="b warn">Testmodus</span>' : '') : '<span class="b">aus</span>' ?>
      <?php if (setting('mail_last_error')): ?><br><span class="b err">Letzter Fehler: <?= e(setting('mail_last_error')) ?></span><?php endif; ?></p>
    <form method="post" action="<?= e(url('settings', ['tab' => 'email'])) ?>">
      <?= csrf_field() ?><input type="hidden" name="a" value="mail">
      <div class="f"><label class="check"><input type="checkbox" name="enabled" value="1" <?= !empty($g['enabled']) ? 'checked' : '' ?>> E-Mail-Versand aktiv</label></div>
      <div class="f"><label>Absender – Shared Mailbox</label><input type="email" name="sender" value="<?= e($g['sender'] ?? '') ?>" placeholder="team@eventcrew-family.lu"></div>
      <div class="f"><label>Verzeichnis-ID (Mandant / Tenant ID)</label><input type="text" name="tenant_id" value="<?= e($g['tenant_id'] ?? '') ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></div>
      <div class="f"><label>Anwendungs-ID (Client ID)</label><input type="text" name="client_id" value="<?= e($g['client_id'] ?? '') ?>" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx"></div>
      <div class="f"><label>Geheimer Clientschlüssel (Wert)</label><input type="password" name="client_secret" autocomplete="off" placeholder="<?= $hasSecret ? '•••••••• gespeichert – leer lassen zum Behalten' : 'Wert aus Entra ID' ?>"></div>
      <div class="f"><label>Antwort an (optional)</label><input type="email" name="reply_to" value="<?= e($g['reply_to'] ?? '') ?>"></div>
      <div class="f"><label>Neue Meldungen melden an (leer = alle Admins)</label><input type="text" name="admin_notify" value="<?= e(implode(', ', (array) ($g['admin_notify'] ?? []))) ?>" placeholder="leer = alle Event-Manager"></div>
      <div class="f"><label class="check"><input type="checkbox" name="save_to_sent" value="1" <?= ($graw ? !empty($g['save_to_sent']) : true) ? 'checked' : '' ?>> In „Gesendete Elemente“ speichern</label></div>
      <button class="btn">Speichern</button>
    </form>
    <form method="post" action="<?= e(url('settings', ['tab' => 'email'])) ?>" style="margin-top:10px"><?= csrf_field() ?><button class="btn dark" name="a" value="mailtest" <?= mail_enabled() ? '' : 'disabled' ?>>Testmail an mich senden</button></form>
  </div>
  <div class="card">
    <h3>So bekommst du die Werte</h3>
    <ol style="font-size:14px;padding-left:18px;line-height:1.6">
      <li><b>entra.microsoft.com</b> → App-Registrierungen → <i>Neue Registrierung</i> (z. B. „EventCrew Team-Portal“).</li>
      <li>Auf der Übersicht: <b>Anwendungs-ID</b> und <b>Verzeichnis-ID</b> kopieren.</li>
      <li>API-Berechtigungen → Microsoft Graph → <b>Anwendungsberechtigungen</b> → <code>Mail.Send</code> → <b>Administratorzustimmung erteilen</b>.</li>
      <li>Zertifikate &amp; Geheimnisse → Neuer geheimer Clientschlüssel → den <b>Wert</b> kopieren (wird nur einmal angezeigt). Ablaufdatum notieren.</li>
      <li>Empfohlen: die App in Exchange Online auf die Shared Mailbox beschränken, sonst darf sie aus jedem Postfach senden.</li>
    </ol>
    <p class="muted" style="font-size:13px">Automatische Mails: Einladungen, Passwort vergessen, neue Schichten (an alle, in BCC), Bestätigung/Absage/Einteilung, neue Meldungen (an die Event-Manager).</p>
    <p class="muted" style="font-size:13px">Schlüssel und Geheimnis werden verschlüsselt gespeichert.</p>
  </div>
</div>

<?php elseif ($tab === 'flyer'): ?>
<div class="grid g2" style="align-items:start">
  <div class="card">
    <h2>Flyer (PDF)</h2>
    <form method="post" enctype="multipart/form-data" action="<?= e(url('settings', ['tab' => 'flyer'])) ?>">
      <?= csrf_field() ?><input type="hidden" name="a" value="flyer">
      <div class="f"><label>Überschrift über den Schichten</label><input type="text" name="headline" maxlength="40" value="<?= e($fl['headline'] ?? '') ?>" placeholder="WIR SUCHEN DICH!"></div>
      <div class="f"><label>Text in der roten Fußzeile</label><input type="text" name="footer" maxlength="40" value="<?= e($fl['footer'] ?? '') ?>" placeholder="EVENTCREW-FAMILY"></div>
      <div class="fr">
        <div class="f"><label>Standard-Kontaktperson</label><input type="text" name="contact" value="<?= e($fl['contact'] ?? '') ?>"></div>
        <div class="f"><label>Standard-Telefon</label><input type="tel" name="phone" value="<?= e($fl['phone'] ?? '') ?>"></div>
      </div>
      <small class="muted" style="display:block;margin:-6px 0 14px">Wird bei neuen Events vorausgefüllt und kann pro Event geändert werden.</small>
      <div class="f"><label>Logo für Flyer und Team-Plan (PNG/JPG)</label><input type="file" name="logo" accept="image/png,image/jpeg">
        <small class="muted"><?= is_file(DATA_DIR . '/logo.jpg') ? 'Eigenes Logo ist hinterlegt.' : 'Aktuell: EventCrew-Pinguin.' ?></small>
        <?php if (is_file(DATA_DIR . '/logo.jpg')): ?><label class="check"><input type="checkbox" name="logo_reset" value="1"> Wieder den Pinguin verwenden</label><?php endif; ?></div>
      <button class="btn">Speichern</button>
    </form>
  </div>
  <div class="card">
    <h3>So funktioniert der Flyer</h3>
    <ul style="font-size:14px;padding-left:18px;line-height:1.6">
      <li>A4, schwarz mit Gelb und Rot, oben das Event-Bild oder das Logo.</li>
      <li>Darunter Titel, Datum, Ort, alle freigegebenen Schichten mit freien Plätzen und die Infos fürs Team.</li>
      <li>Rechts ein QR-Code: Er führt direkt zur Event-Seite im Portal, wo man sich meldet.</li>
      <li>Öffnen unter <b>Events → Event → Flyer (PDF)</b>.</li>
    </ul>
  </div>
</div>

<?php elseif ($tab === 'updates'):
  $u = upd_cfg(); $latest = json_decode((string) setting('update_latest', ''), true) ?: [];
  $backups = glob(DATA_DIR . '/backups/portal-*.zip') ?: []; usort($backups, fn($a, $b) => filemtime($b) <=> filemtime($a));
  $log = is_file(DATA_DIR . '/update.log') ? array_slice(file(DATA_DIR . '/update.log', FILE_IGNORE_NEW_LINES), -8) : [];
  $newer = !empty($latest['version']) && version_compare($latest['version'], app_version(), '>');
?>
<div class="grid g2" style="align-items:start">
  <div>
    <div class="card" style="<?= $newer ? 'border-left:4px solid var(--orange)' : '' ?>">
      <div class="card-h"><h2>Version <?= e(app_version()) ?></h2><?= $newer ? '<span class="b or">Update ' . e($latest['version']) . ' verfügbar</span>' : '<span class="b ok">aktuell</span>' ?></div>
      <p style="font-size:14px;margin-top:0">Zuletzt geprüft: <b><?= setting('update_last_check') ? fdate(setting('update_last_check')) : 'noch nie' ?></b>
        <?php if (setting('update_last_error')): ?><br><span class="b err"><?= e(setting('update_last_error')) ?></span><?php endif; ?></p>
      <?php if ($newer): ?>
        <div class="card flat" style="margin-bottom:12px"><b><?= e($latest['name'] ?: $latest['version']) ?></b>
          <?php if (!empty($latest['notes'])): ?><div style="white-space:pre-line;font-size:14px;margin-top:6px"><?= e(mb_strimwidth($latest['notes'], 0, 1500, '…')) ?></div><?php endif; ?></div>
      <?php endif; ?>
      <form method="post" action="<?= e(url('settings', ['tab' => 'updates'])) ?>" class="row"><?= csrf_field() ?>
        <?php if ($newer): ?><button class="btn" name="a" value="update_install" data-confirm="Version <?= e($latest['version']) ?> jetzt installieren? Vorher wird automatisch eine Sicherung angelegt.">Jetzt installieren</button><?php endif; ?>
        <button class="btn ghost" name="a" value="update_check" <?= $u['repo'] ? '' : 'disabled' ?>>Nach Updates suchen</button>
      </form>
      <p class="muted" style="font-size:13px;margin-bottom:0">Datenbank, Unterschriften, Einstellungen und der Ordner <code>data/</code> werden bei Updates nie verändert.</p>
    </div>
    <div class="card">
      <h3>Sicherungen</h3>
      <?php if (!$backups): ?><p class="muted" style="font-size:14px">Noch keine – vor jedem Update wird automatisch eine angelegt.</p><?php endif; ?>
      <?php foreach (array_slice($backups, 0, 5) as $b): ?>
        <form method="post" action="<?= e(url('settings', ['tab' => 'updates'])) ?>" class="person" style="margin-bottom:6px"><?= csrf_field() ?><input type="hidden" name="file" value="<?= e(basename($b)) ?>">
          <div style="flex:1"><span class="n"><?= e(basename($b, '.zip')) ?></span><br><small><?= date('d.m.Y H:i', filemtime($b)) ?></small></div>
          <button class="btn ghost sm" name="a" value="update_rollback" data-confirm="Diese Version wiederherstellen?">Wiederherstellen</button></form>
      <?php endforeach; ?>
      <?php if ($log): ?><h3 style="margin-top:14px">Protokoll</h3><pre style="font-size:12px;white-space:pre-wrap;background:var(--bg);padding:10px;border-radius:8px;margin:0"><?= e(implode("\n", $log)) ?></pre><?php endif; ?>
    </div>
  </div>
  <div class="card">
    <h2>Update-Quelle (GitHub)</h2>
    <form method="post" action="<?= e(url('settings', ['tab' => 'updates'])) ?>">
      <?= csrf_field() ?><input type="hidden" name="a" value="update_save">
      <div class="f"><label>Repository</label><input type="text" name="update_repo" value="<?= e($u['repo']) ?>" placeholder="z. B. ticket24lu/eventcrew-portal"></div>
      <div class="f"><label>GitHub-Token (nur Lesen)</label><input type="password" name="update_token" autocomplete="off" placeholder="<?= $u['token'] ? '•••••••• gespeichert – leer lassen zum Behalten' : 'nur bei privatem Repository nötig' ?>">
        <small class="muted">Fine-grained Token, nur dieses Repository, Berechtigung „Contents: Read-only“.</small></div>
      <div class="f"><label class="check"><input type="checkbox" name="update_auto" value="1" <?= $u['auto'] ? 'checked' : '' ?>> Updates automatisch installieren</label>
        <small class="muted">Der Cronjob prüft stündlich. Ist der Haken aus, siehst du hier nur einen Hinweis und installierst per Klick.</small></div>
      <button class="btn">Speichern & prüfen</button>
    </form>
  </div>
</div>

<?php endif; ?>
