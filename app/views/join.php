<?php
$tab = ($_GET['tab'] ?? $tab) === 'login' ? 'login' : 'new';
$pageTitle = $ev['title'];
$artTitle = e(t('Mach mit bei')) . '<br><span class="hl">' . e($ev['title']) . '</span>';
$artText = ev_when($ev) . ($ev['location'] ? ' · ' . $ev['location'] : '');
$free = 0; foreach ($shiftsOpen as $s) { $free += max(0, $s['needed'] - $s['approved']); }
$authClass = 'joinpage';
ob_start(); $fs = $flyerShifts; $withQr = false; $fk = $k; require APP_DIR . '/views/flyer_card.php'; $artHtml = ob_get_clean();
$self = ['id' => $ev['id'], 'k' => $k];
require APP_DIR . '/views/auth_top.php'; ?>
      <div class="joinev">
        <b><?= e($ev['title']) ?></b>
        <small><?= e(ev_when($ev)) ?><?= $ev['location'] ? ' · ' . e($ev['location']) : '' ?></small>
        <?php if ($free): ?><span class="b ok"><?= e(t('noch %d Plätze frei', $free)) ?></span><?php endif; ?>
      </div>
      <div class="seg" role="tablist">
        <a href="<?= e(url('join', $self)) ?>" class="<?= $tab === 'new' ? 'on' : '' ?>" role="tab"><?= e(t('Neu hier')) ?></a>
        <a href="<?= e(url('join', $self + ['tab' => 'login'])) ?>" class="<?= $tab === 'login' ? 'on' : '' ?>" role="tab"><?= e(t('Ich habe schon ein Konto')) ?></a>
      </div>
      <?php if (!empty($error)): ?><div class="flash err"><?= e($error) ?></div><?php endif; ?>

      <?php if ($tab === 'new'): ?>
      <p class="muted" style="margin-top:0;font-size:14px"><?= e(t('Leg in einer Minute dein Konto an. Danach wählst du direkt deine Schicht.')) ?></p>
      <form method="post" action="<?= e(url('join', $self)) ?>">
        <?= csrf_field() ?><input type="hidden" name="a" value="register"><input type="hidden" name="lang" value="<?= e(lang()) ?>">
        <div class="f"><label for="n"><?= e(t('Vor- und Nachname')) ?></label><input id="n" type="text" name="name" required minlength="3" autocomplete="name" value="<?= e($_POST['name'] ?? '') ?>"></div>
        <div class="f"><label for="em"><?= e(t('E-Mail')) ?></label><input id="em" type="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="f"><label for="ph"><?= e(t('Handynummer')) ?> <span class="muted" style="font-weight:400"><?= e(t('für den Event-Manager')) ?></span></label><input id="ph" type="tel" name="phone" autocomplete="tel" value="<?= e($_POST['phone'] ?? '') ?>"></div>
        <div class="fr">
          <div class="f"><label for="p1"><?= e(t('Passwort (mind. %d Zeichen)', PW_MIN)) ?></label><input id="p1" type="password" name="password" minlength="<?= PW_MIN ?>" autocomplete="new-password" required></div>
          <div class="f"><label for="p2"><?= e(t('Passwort wiederholen')) ?></label><input id="p2" type="password" name="password2" minlength="<?= PW_MIN ?>" autocomplete="new-password" required></div>
        </div>
        <label class="check" style="align-items:flex-start;margin-bottom:14px;font-size:13.5px"><input type="checkbox" name="consent" value="1" required style="margin-top:2px"> <span><?= e(t('Ich bin einverstanden, dass der Event-Manager meinen Namen, meine E-Mail und meine Handynummer für die Team-Planung nutzt.')) ?></span></label>
        <button class="btn" style="width:100%;padding:13px;font-size:15px"><?= e(t('Konto erstellen & Schicht wählen')) ?></button>
      </form>
      <?php else: ?>
      <form method="post" action="<?= e(url('join', $self + ['tab' => 'login'])) ?>">
        <?= csrf_field() ?><input type="hidden" name="a" value="login">
        <div class="f"><label for="l"><?= e(t('E-Mail')) ?></label><input id="l" type="email" name="email" autocomplete="username" required value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div class="f"><label for="pw"><?= e(t('Passwort')) ?></label><input id="pw" type="password" name="password" autocomplete="current-password" required></div>
        <button class="btn" style="width:100%;padding:13px;font-size:15px"><?= e(t('Anmelden')) ?></button>
      </form>
      <p style="margin:16px 0 0;font-size:14px"><a href="<?= e(url('forgot')) ?>"><?= e(t('Passwort vergessen?')) ?></a></p>
      <?php endif; ?>
      <details class="fl-mobile"><summary><?= e(t('Flyer ansehen')) ?></summary><?= $artHtml ?></details>
<?php require APP_DIR . '/views/auth_bottom.php'; ?>
