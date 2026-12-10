<div class="grid side-grid" style="align-items:start">
  <div class="card">
    <div class="card-h"><h2><?= e(t('Team')) ?></h2><span class="b"><?= e(t('%d Personen', count($list))) ?></span></div>
    <?php if (!$list): ?><div class="empty"><b><?= e(t('Noch niemand im Team')) ?></b><?= e(t('Rechts jemanden einladen.')) ?></div><?php else: ?>
    <div class="scroll"><table class="tbl team">
      <thead><tr><th><?= e(t('Name')) ?></th><th class="hide-m"><?= e(t('Kontakt')) ?></th><th><?= e(t('Status')) ?></th><th class="r"><?= e(t('Kommend')) ?></th><th class="r hide-m"><?= e(t('Gesamt')) ?></th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $s): ?>
        <tr style="<?= $s['active'] ? '' : 'opacity:.5' ?>">
          <td class="c-name"><div class="row" style="flex-wrap:nowrap"><span class="av" style="width:30px;height:30px;font-size:12px"><?= initials($s['name']) ?></span><b><?= e($s['name']) ?></b></div></td>
          <td class="hide-m"><small><?= e($s['email']) ?><br><?= e($s['phone']) ?><?= $s['lang'] ? ' · ' . e(LANG_SHORT[$s['lang']] ?? '') : '' ?></small></td>
          <td class="c-status"><?= $s['role'] !== 'staff' ? '<span class="b navy">' . e(role_label($s['role'])) . '</span> ' : '' ?>
            <?= str_starts_with((string) $s['source'], 'event:') ? '<span class="b" title="' . e(t('Über QR-Code / Event-Link registriert')) . '">QR</span> ' : '' ?>
            <?= !$s['active'] ? '<span class="b err">' . e(t('gesperrt')) . '</span>' : (!$s['password_hash'] ? '<span class="b or">' . e(t('eingeladen')) . '</span>' : '<span class="b ok">' . e(t('aktiv')) . '</span>') ?></td>
          <td class="r c-up"><?= (int) $s['upcoming'] ?></td>
          <td class="r hide-m"><?= (int) $s['total'] ?></td>
          <td class="r c-open"><a class="btn ghost sm" href="<?= e(url('staff_edit', ['id' => $s['id']])) ?>"><?= e(t('Öffnen')) ?></a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3><?= e(t('Person einladen')) ?></h3>
    <p class="muted" style="margin-top:0;font-size:14px"><?= e(t('Die Person bekommt eine E-Mail aus eurer Shared Mailbox und legt damit ihr Passwort fest. Der Link gilt %d Tage.', INVITE_DAYS)) ?></p>
    <?php if (!mail_enabled()): ?><div class="flash warn"><?= e(t('E-Mail ist noch nicht eingerichtet. Du bekommst dann den Einladungs-Link angezeigt und gibst ihn selbst weiter.')) ?><?php if (is_super()): ?> <a href="<?= e(url('settings', ['tab' => 'email'])) ?>"><?= e(t('Jetzt einrichten')) ?></a><?php endif; ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="a" value="invite">
      <div class="f"><label><?= e(t('Name')) ?></label><input type="text" name="name" required autocomplete="off"></div>
      <div class="f"><label><?= e(t('E-Mail')) ?></label><input type="email" name="email" required autocomplete="off"></div>
      <div class="f"><label><?= e(t('Handy')) ?> <span class="muted" style="font-weight:400"><?= e(t('optional')) ?></span></label><input type="tel" name="phone" autocomplete="off"></div>
      <div class="fr">
        <div class="f"><label><?= e(t('Rolle')) ?></label><?php $curRole = 'staff'; require APP_DIR . '/views/role_select.php'; ?></div>
        <div class="f"><label><?= e(t('Sprache')) ?></label><?php $curLang = default_lang(); $withDefault = false; require APP_DIR . '/views/lang_select.php'; ?></div>
      </div>
      <button class="btn"><?= e(t('Einladung senden')) ?></button>
    </form>
  </div>
</div>
