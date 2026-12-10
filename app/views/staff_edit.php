<?php $self = (int) $s['id'] === (int) $admin['id']; ?>
<?php if (!empty($askDelete)): ?>
  <div class="card delbox">
    <h3><?= e(t('%s wirklich löschen?', $s['name'])) ?></h3>
    <p style="margin-top:0"><?= e(t('Das Konto und alle Meldungen zu Schichten werden endgültig gelöscht. Das lässt sich nicht rückgängig machen. Besser: Zugang sperren.')) ?></p>
    <form method="post" action="<?= e(url('staff_edit', ['id' => $s['id']])) ?>" class="row"><?= csrf_field() ?>
      <input type="hidden" name="confirm_email" value="<?= e($s['email']) ?>">
      <button class="btn bad" name="a" value="delete_confirmed"><?= e(t('Ja, endgültig löschen')) ?></button>
      <a class="btn ghost" href="<?= e(url('staff_edit', ['id' => $s['id']])) ?>"><?= e(t('Abbrechen')) ?></a>
    </form>
  </div>
<?php endif; ?>
<?php if ($link): ?>
  <div class="card" style="border-left:4px solid var(--orange)">
    <h3><?= e(t('Link zum Weitergeben')) ?></h3>
    <p class="muted" style="margin-top:0;font-size:14px"><?= e(t('Schick diesen Link z. B. per WhatsApp an %s. Er funktioniert nur einmal.', $s['name'])) ?></p>
    <div class="row"><input type="text" id="invLink" readonly value="<?= e($link) ?>" style="flex:1;min-width:220px;font-family:monospace;font-size:13px">
      <button class="btn dark sm" type="button" data-copy="#invLink" data-done="<?= e(t('Kopiert ✓')) ?>"><?= e(t('Kopieren')) ?></button></div>
  </div>
<?php endif; ?>
<div class="grid g2" style="align-items:start">
  <div class="card">
    <div class="card-h"><h2><?= e(t('Stammdaten')) ?></h2>
      <?= !$s['active'] ? '<span class="b err">' . e(t('gesperrt')) . '</span>' : (!$s['password_hash'] ? '<span class="b or">' . e(t('Einladung offen')) . '</span>' : '<span class="b ok">' . e(t('aktiv')) . '</span>') ?></div>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="a" value="save">
      <div class="f"><label><?= e(t('Name')) ?></label><input type="text" name="name" value="<?= e($s['name']) ?>" required></div>
      <div class="f"><label><?= e(t('E-Mail (Login)')) ?></label><input type="email" name="email" value="<?= e($s['email']) ?>" required></div>
      <div class="fr">
        <div class="f"><label><?= e(t('Handy')) ?></label><input type="tel" name="phone" value="<?= e($s['phone']) ?>"></div>
        <div class="f"><label><?= e(t('Sprache')) ?></label><?php $curLang = (string) $s['lang']; $withDefault = true; require APP_DIR . '/views/lang_select.php'; ?></div>
      </div>
      <?php if (!$self): ?>
      <div class="fr">
        <div class="f"><label><?= e(t('Rolle')) ?></label><?php $curRole = $s['role']; require APP_DIR . '/views/role_select.php'; ?></div>
        <div class="f"><label>&nbsp;</label><label class="check"><input type="checkbox" name="active" value="1" <?= $s['active'] ? 'checked' : '' ?>> <?= e(t('Zugang aktiv')) ?></label></div>
      </div>
      <?php else: ?><p class="muted" style="font-size:14px"><?= e(t('Rolle')) ?>: <b><?= e(role_label($s['role'])) ?></b></p><?php endif; ?>
      <div class="f"><label><?= e(t('Interne Notiz')) ?></label><textarea name="notes"><?= e($s['notes']) ?></textarea></div>
      <button class="btn"><?= e(t('Speichern')) ?></button>
    </form>
  </div>
  <div>
    <div class="card">
      <h3><?= e(t('Zugang')) ?></h3>
      <p style="font-size:14px;margin-top:0">
        <?php if (!$s['password_hash']): ?><?= e(t('Eingeladen am %s', $s['invited_at'] ? fdate($s['invited_at']) : '–')) ?><?= $s['token_purpose'] === 'invite' && $s['token_expires'] && strtotime($s['token_expires']) < time() ? ' · <span class="b err">' . e(t('Link abgelaufen')) . '</span>' : '' ?>
        <?php else: ?><?= e(t('Letzter Login: %s', $s['last_login'] ? fdate($s['last_login']) : t('noch nie'))) ?><?php endif; ?></p>
      <form method="post" class="row"><?= csrf_field() ?>
        <?php if (!$s['password_hash']): ?><button class="btn sm" name="a" value="invite"><?= e(t('Einladung erneut senden')) ?></button>
        <?php elseif (!$self): ?><button class="btn ghost sm" name="a" value="reset" data-confirm="<?= e(t('Link zum Zurücksetzen des Passworts senden?')) ?>"><?= e(t('Passwort-Link senden')) ?></button><?php endif; ?>
        <?php if (!$self): ?><span class="sp"></span><button class="btn bad sm" name="a" value="delete"><?= e(t('Löschen')) ?>…</button><?php endif; ?>
      </form>
    </div>
    <div class="card">
      <h3><?= e(t('Einsätze')) ?></h3>
      <?php if (!$hist): ?><div class="empty"><b><?= e(t('Noch keine Einsätze')) ?></b></div><?php endif; ?>
      <table class="tbl"><tbody>
        <?php foreach ($hist as $h): ?>
          <tr><td><small><?= date('d.m.Y', strtotime($h['start_at'])) ?></small></td><td><b><?= e($h['event_title']) ?></b><br><small><?= e($h['position']) ?></small></td><td class="r"><?= status_badge($h['status']) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
    </div>
  </div>
</div>
