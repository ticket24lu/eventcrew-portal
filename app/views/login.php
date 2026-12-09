<?php $pageTitle = 'Anmelden'; require APP_DIR . '/views/auth_top.php'; ?>
      <h2 style="margin-bottom:4px">Anmelden</h2>
      <p class="muted" style="margin-top:0">Mit deiner E-Mail und deinem Passwort. Zugang gibt es nur per Einladung vom Event-Manager.</p>
      <?php if (!empty($error)): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
      <form method="post" action="<?= e(url('login')) ?>">
        <?= csrf_field() ?>
        <div class="f"><label for="l">E-Mail</label><input id="l" type="email" name="email" autocomplete="username" required autofocus value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="f"><label for="pw">Passwort</label><input id="pw" type="password" name="password" autocomplete="current-password" required></div>
        <button class="btn" style="width:100%;padding:13px;font-size:15px">Anmelden</button>
      </form>
      <p style="margin:16px 0 0;font-size:14px"><a href="<?= e(url('forgot')) ?>">Passwort vergessen?</a></p>
      <p class="muted" style="font-size:13px;margin:10px 0 0">Noch kein Zugang? Frag den Event-Manager nach einer Einladung.</p>
<?php require APP_DIR . '/views/auth_bottom.php'; ?>
