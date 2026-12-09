<div class="grid g2" style="align-items:start">
  <div class="card">
    <h2><?= e(t('Meine Daten')) ?></h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="a" value="profile">
      <div class="f"><label><?= e(t('Name')) ?></label><input type="text" name="name" value="<?= e($u['name']) ?>" required></div>
      <div class="f"><label><?= e(t('E-Mail (Login)')) ?></label><input type="email" value="<?= e($u['email']) ?>" disabled><small class="muted"><?= e(t('Ändern kann das nur der Event-Manager.')) ?></small></div>
      <div class="f"><label><?= e(t('Handy')) ?></label><input type="tel" name="phone" value="<?= e($u['phone']) ?>" autocomplete="tel"></div>
      <div class="f"><label><?= e(t('Sprache')) ?></label><?php $curLang = (string) $u['lang']; $withDefault = true; require APP_DIR . '/views/lang_select.php'; ?>
        <small class="muted"><?= e(t('Gilt für das Portal und für deine E-Mails.')) ?></small></div>
      <p class="muted" style="font-size:14px"><?= e(t('Rolle')) ?>: <b><?= e(role_label($u['role'])) ?></b></p>
      <button class="btn"><?= e(t('Speichern')) ?></button>
    </form>
  </div>
  <div class="card">
    <h2><?= e(t('Passwort ändern')) ?></h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="a" value="password">
      <input type="email" value="<?= e($u['email']) ?>" autocomplete="username" hidden>
      <div class="f"><label><?= e(t('Aktuelles Passwort')) ?></label><input type="password" name="current" autocomplete="current-password" required></div>
      <div class="f"><label><?= e(t('Neues Passwort (mind. %d Zeichen)', PW_MIN)) ?></label><input type="password" name="password" minlength="<?= PW_MIN ?>" autocomplete="new-password" required></div>
      <div class="f"><label><?= e(t('Neues Passwort wiederholen')) ?></label><input type="password" name="password2" minlength="<?= PW_MIN ?>" autocomplete="new-password" required></div>
      <button class="btn dark"><?= e(t('Passwort ändern')) ?></button>
    </form>
    <p style="margin:18px 0 0"><a class="btn ghost" href="<?= e(url('logout')) ?>"><?= e(t('Abmelden')) ?></a></p>
  </div>
</div>
