<div class="grid g2" style="align-items:start">
  <div class="card">
    <h2>Meine Daten</h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="a" value="profile">
      <div class="f"><label>Name</label><input type="text" name="name" value="<?= e($u['name']) ?>" required></div>
      <div class="f"><label>E-Mail (Login)</label><input type="email" value="<?= e($u['email']) ?>" disabled><small class="muted">Ändern kann das nur der Event-Manager.</small></div>
      <div class="f"><label>Handy</label><input type="tel" name="phone" value="<?= e($u['phone']) ?>" autocomplete="tel"></div>
      <button class="btn">Speichern</button>
    </form>
  </div>
  <div class="card">
    <h2>Passwort ändern</h2>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="a" value="password">
      <input type="email" value="<?= e($u['email']) ?>" autocomplete="username" hidden>
      <div class="f"><label>Aktuelles Passwort</label><input type="password" name="current" autocomplete="current-password" required></div>
      <div class="f"><label>Neues Passwort (mind. <?= PW_MIN ?> Zeichen)</label><input type="password" name="password" minlength="<?= PW_MIN ?>" autocomplete="new-password" required></div>
      <div class="f"><label>Neues Passwort wiederholen</label><input type="password" name="password2" minlength="<?= PW_MIN ?>" autocomplete="new-password" required></div>
      <button class="btn dark">Passwort ändern</button>
    </form>
    <p style="margin:18px 0 0"><a class="btn ghost" href="<?= e(url('logout')) ?>">Abmelden</a></p>
  </div>
</div>
