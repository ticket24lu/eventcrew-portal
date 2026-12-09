<?php $pageTitle = t('Einrichtung'); $artTitle = t('Willkommen im<br><span class="hl">Team-Portal.</span>'); $artText = t('Einmalige Einrichtung. E-Mail, Flyer und Updates stellst du danach unter „Einstellungen“ ein.');
require APP_DIR . '/views/auth_top.php'; ?>
      <h2 style="margin-bottom:4px"><?= e(t('Ersteinrichtung')) ?></h2>
      <p class="muted" style="margin-top:0;font-size:14px"><?= e(t('Du wirst der erste Event-Manager (Admin). Diese Seite ist nur erreichbar, bis die Einrichtung fertig ist.')) ?></p>
      <?php if (!empty($error)): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('setup')) ?>">
        <?= csrf_field() ?>
        <div class="f"><label><?= e(t('Name des Portals')) ?></label><input type="text" name="app_name" value="<?= e($_POST['app_name'] ?? 'EventCrew-Family Team') ?>"></div>
        <div class="f"><label><?= e(t('Dein Name')) ?></label><input type="text" name="name" required value="<?= e($_POST['name'] ?? '') ?>"></div>
        <div class="f"><label><?= e(t('Deine E-Mail')) ?></label><input type="email" name="email" required autocomplete="username" value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="f"><label><?= e(t('Passwort (mind. %d Zeichen)', PW_MIN)) ?></label><input type="password" name="password" required minlength="<?= PW_MIN ?>" autocomplete="new-password"></div>
        <div class="f"><label><?= e(t('Passwort wiederholen')) ?></label><input type="password" name="password2" required minlength="<?= PW_MIN ?>" autocomplete="new-password"></div>
        <button class="btn" style="width:100%;padding:12px"><?= e(t('Einrichten & loslegen')) ?> →</button>
      </form>
<?php require APP_DIR . '/views/auth_bottom.php'; ?>
