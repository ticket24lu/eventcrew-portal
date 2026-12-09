<?php
$invite = $u && $u['token_purpose'] === 'invite';
$pageTitle = $invite ? 'Willkommen' : 'Neues Passwort';
if ($invite) { $artTitle = 'Willkommen in der<br><span class="hl">Crew!</span>'; $artText = 'Leg dein Passwort fest – danach siehst du alle Events und meldest dich für Schichten.'; }
require APP_DIR . '/views/auth_top.php'; ?>
      <?php if (!$u): ?>
        <h2>Link ungültig</h2>
        <p class="muted">Dieser Link ist abgelaufen oder wurde schon benutzt. Fordere einen neuen an oder frag den Event-Manager nach einer neuen Einladung.</p>
        <a class="btn" href="<?= e(url('forgot')) ?>">Neuen Link anfordern</a>
      <?php else: ?>
        <h2 style="margin-bottom:4px"><?= $invite ? 'Hallo ' . e(explode(' ', $u['name'])[0]) . '!' : 'Neues Passwort' ?></h2>
        <p class="muted" style="margin-top:0">Konto: <b><?= e($u['email']) ?></b></p>
        <?php if ($error): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>
        <form method="post" action="<?= e(url('password', ['t' => $tok])) ?>">
          <?= csrf_field() ?>
          <input type="email" name="email" value="<?= e($u['email']) ?>" autocomplete="username" hidden>
          <div class="f"><label for="p1">Passwort (mind. <?= PW_MIN ?> Zeichen)</label><input id="p1" type="password" name="password" minlength="<?= PW_MIN ?>" autocomplete="new-password" required autofocus></div>
          <div class="f"><label for="p2">Passwort wiederholen</label><input id="p2" type="password" name="password2" minlength="<?= PW_MIN ?>" autocomplete="new-password" required></div>
          <?php if ($invite): ?><div class="f"><label for="ph">Handynummer <span class="muted" style="font-weight:400">für den Event-Manager</span></label><input id="ph" type="tel" name="phone" autocomplete="tel" value="<?= e($u['phone']) ?>"></div><?php endif; ?>
          <button class="btn" style="width:100%;padding:12px"><?= $invite ? 'Konto aktivieren' : 'Passwort speichern' ?></button>
        </form>
      <?php endif; ?>
<?php require APP_DIR . '/views/auth_bottom.php'; ?>
