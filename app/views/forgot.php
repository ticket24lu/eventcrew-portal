<?php $pageTitle = t('Passwort vergessen'); require APP_DIR . '/views/auth_top.php'; ?>
      <h2 style="margin-bottom:4px"><?= e(t('Passwort vergessen')) ?></h2>
      <?php if ($done): ?>
        <div class="flash ok"><?= e(t('Wenn es zu dieser E-Mail ein Konto gibt, ist jetzt ein Link unterwegs. Er gilt %d Stunden. Schau auch im Spam-Ordner nach.', RESET_HOURS)) ?></div>
        <a class="btn ghost" href="<?= e(url('login')) ?>">← <?= e(t('Zur Anmeldung')) ?></a>
      <?php else: ?>
        <p class="muted" style="margin-top:0"><?= e(t('Gib deine E-Mail ein. Du bekommst einen Link, mit dem du ein neues Passwort festlegst.')) ?></p>
        <form method="post" action="<?= e(url('forgot')) ?>">
          <?= csrf_field() ?>
          <div class="f"><label for="l"><?= e(t('E-Mail')) ?></label><input id="l" type="email" name="email" autocomplete="username" required autofocus></div>
          <button class="btn" style="width:100%;padding:12px"><?= e(t('Link senden')) ?></button>
        </form>
        <p style="margin:16px 0 0;font-size:14px"><a href="<?= e(url('login')) ?>">← <?= e(t('Zur Anmeldung')) ?></a></p>
      <?php endif; ?>
<?php require APP_DIR . '/views/auth_bottom.php'; ?>
