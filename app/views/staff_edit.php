<?php $self = (int) $s['id'] === (int) $admin['id']; ?>
<?php if ($link): ?>
  <div class="card" style="border-left:4px solid var(--orange)">
    <h3>Link zum Weitergeben</h3>
    <p class="muted" style="margin-top:0;font-size:14px">Schick diesen Link z. B. per WhatsApp an <?= e($s['name']) ?>. Er funktioniert nur einmal.</p>
    <div class="row"><input type="text" id="invLink" readonly value="<?= e($link) ?>" style="flex:1;min-width:220px;font-family:monospace;font-size:13px">
      <button class="btn dark sm" type="button" data-copy="#invLink">Kopieren</button></div>
  </div>
<?php endif; ?>
<div class="grid g2" style="align-items:start">
  <div class="card">
    <div class="card-h"><h2>Stammdaten</h2>
      <?= !$s['active'] ? '<span class="b err">gesperrt</span>' : (!$s['password_hash'] ? '<span class="b or">Einladung offen</span>' : '<span class="b ok">aktiv</span>') ?></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="a" value="save">
      <div class="f"><label>Name</label><input type="text" name="name" value="<?= e($s['name']) ?>" required></div>
      <div class="f"><label>E-Mail (Login)</label><input type="email" name="email" value="<?= e($s['email']) ?>" required></div>
      <div class="f"><label>Handy</label><input type="tel" name="phone" value="<?= e($s['phone']) ?>"></div>
      <?php if (!$self): ?>
      <div class="fr">
        <div class="f"><label>Rolle</label><select name="role"><option value="staff">Crew</option><option value="admin" <?= $s['role'] === 'admin' ? 'selected' : '' ?>>Event-Manager (Admin)</option></select></div>
        <div class="f"><label>&nbsp;</label><label class="check"><input type="checkbox" name="active" value="1" <?= $s['active'] ? 'checked' : '' ?>> Zugang aktiv</label></div>
      </div>
      <?php endif; ?>
      <div class="f"><label>Interne Notiz</label><textarea name="notes"><?= e($s['notes']) ?></textarea></div>
      <button class="btn">Speichern</button>
    </form>
  </div>
  <div>
    <div class="card">
      <h3>Zugang</h3>
      <p style="font-size:14px;margin-top:0">
        <?php if (!$s['password_hash']): ?>Eingeladen am <?= $s['invited_at'] ? fdate($s['invited_at']) : '–' ?><?= $s['token_purpose'] === 'invite' && $s['token_expires'] && strtotime($s['token_expires']) < time() ? ' · <span class="b err">Link abgelaufen</span>' : '' ?>
        <?php else: ?>Letzter Login: <?= $s['last_login'] ? fdate($s['last_login']) : 'noch nie' ?><?php endif; ?></p>
      <form method="post" class="row"><?= csrf_field() ?>
        <?php if (!$s['password_hash']): ?><button class="btn sm" name="a" value="invite">Einladung erneut senden</button>
        <?php elseif (!$self): ?><button class="btn ghost sm" name="a" value="reset" data-confirm="Link zum Zurücksetzen des Passworts senden?">Passwort-Link senden</button><?php endif; ?>
        <?php if (!$self): ?><span class="sp"></span><button class="btn bad sm" name="a" value="delete" data-confirm="<?= e($s['name']) ?> mit allen Meldungen löschen? Besser: Zugang sperren.">Löschen</button><?php endif; ?>
      </form>
    </div>
    <div class="card">
      <h3>Einsätze</h3>
      <?php if (!$hist): ?><div class="empty"><b>Noch keine Einsätze</b></div><?php endif; ?>
      <table class="tbl"><tbody>
        <?php foreach ($hist as $h): ?>
          <tr><td><small><?= date('d.m.Y', strtotime($h['start_at'])) ?></small></td><td><b><?= e($h['event_title']) ?></b><br><small><?= e($h['position']) ?></small></td><td class="r"><?= status_badge($h['status']) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>
