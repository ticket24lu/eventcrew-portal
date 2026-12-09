<div class="grid side-grid" style="align-items:start">
  <div class="card">
    <div class="card-h"><h2>Team</h2><span class="b"><?= count($list) ?> Personen</span></div>
    <?php if (!$list): ?><div class="empty"><b>Noch niemand im Team</b>Rechts jemanden einladen.</div><?php else: ?>
    <div class="scroll"><table class="tbl">
      <thead><tr><th>Name</th><th class="hide-m">Kontakt</th><th>Status</th><th class="r">Kommend</th><th class="r hide-m">Gesamt</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($list as $s): ?>
        <tr style="<?= $s['active'] ? '' : 'opacity:.5' ?>">
          <td><div class="row" style="flex-wrap:nowrap"><span class="av" style="width:30px;height:30px;font-size:12px"><?= initials($s['name']) ?></span><b><?= e($s['name']) ?></b></div></td>
          <td class="hide-m"><small><?= e($s['email']) ?><br><?= e($s['phone']) ?></small></td>
          <td><?= $s['role'] === 'admin' ? '<span class="b navy">Event-Manager</span> ' : '' ?>
            <?= !$s['active'] ? '<span class="b err">gesperrt</span>' : (!$s['password_hash'] ? '<span class="b or">eingeladen</span>' : '<span class="b ok">aktiv</span>') ?></td>
          <td class="r"><?= (int) $s['upcoming'] ?></td>
          <td class="r hide-m"><?= (int) $s['total'] ?></td>
          <td class="r"><a class="btn ghost sm" href="<?= e(url('staff_edit', ['id' => $s['id']])) ?>">Öffnen</a></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <?php endif; ?>
  </div>

  <div class="card">
    <h3>Person einladen</h3>
    <p class="muted" style="margin-top:0;font-size:14px">Die Person bekommt eine E-Mail aus eurer Shared Mailbox und legt damit ihr Passwort fest. Der Link gilt <?= INVITE_DAYS ?> Tage.</p>
    <?php if (!mail_enabled()): ?><div class="flash warn">E-Mail ist noch nicht eingerichtet. Du bekommst dann den Einladungs-Link angezeigt und gibst ihn selbst weiter. <a href="<?= e(url('settings', ['tab' => 'email'])) ?>">Jetzt einrichten</a></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="a" value="invite">
      <div class="f"><label>Name</label><input type="text" name="name" required autocomplete="off"></div>
      <div class="f"><label>E-Mail</label><input type="email" name="email" required autocomplete="off"></div>
      <div class="f"><label>Handy <span class="muted" style="font-weight:400">optional</span></label><input type="tel" name="phone" autocomplete="off"></div>
      <div class="f"><label>Rolle</label><select name="role"><option value="staff">Crew (meldet sich für Schichten)</option><option value="admin">Event-Manager (Admin)</option></select></div>
      <button class="btn">Einladung senden</button>
    </form>
  </div>
</div>
