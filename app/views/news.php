<div class="grid <?= $manager ? 'side-grid' : '' ?>" style="align-items:start">
  <div>
    <?php if (!$list): ?><div class="card"><div class="empty"><b><?= e(t('Noch keine Neuigkeiten')) ?></b><?= e($manager ? t('Rechts die erste Information schreiben.') : t('Sobald es Infos gibt, stehen sie hier.')) ?></div></div><?php endif; ?>
    <?php foreach ($list as $n): ?>
      <article class="card newspost <?= $n['pinned'] ? 'pinned' : '' ?>">
        <div class="card-h"><h2><?= e($n['title']) ?></h2><?= $n['pinned'] ? '<span class="b or">' . e(t('Wichtig')) . '</span>' : '' ?></div>
        <div class="newsbody"><?= nl2br(e($n['body'])) ?></div>
        <?php if ($n['event_id'] && $n['event_title']): ?><p style="margin:12px 0 0"><a class="btn ghost sm" href="<?= e(url('info', ['id' => $n['event_id']])) ?>"><?= e($n['event_title']) ?> →</a></p><?php endif; ?>
        <div class="row newsmeta">
          <small><?= e(fdate($n['created_at'])) ?><?= $n['author'] && $manager ? ' · ' . e($n['author']) : '' ?><?= $manager ? ' · ' . e($n['mailed_at'] ? t('per Mail gesendet am %s', lu_date($n['mailed_at'])) : t('nicht per Mail gesendet')) : '' ?></small>
          <?php if ($manager): ?>
            <span class="sp"></span>
            <a class="btn ghost sm" href="<?= e(url('news', ['edit' => $n['id']])) ?>#form"><?= e(t('Bearbeiten')) ?></a>
            <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $n['id'] ?>">
              <button class="btn ghost sm" name="a" value="mail" data-confirm="<?= e(t('Diese Neuigkeit jetzt an das ganze Team mailen?')) ?>">✉ <?= e($n['mailed_at'] ? t('Erneut mailen') : t('Per Mail senden')) ?></button>
              <button class="btn bad sm" name="a" value="delete" data-confirm="<?= e(t('Neuigkeit löschen?')) ?>"><?= e(t('Löschen')) ?></button></form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
  <?php if ($manager): ?>
  <div class="card" id="form">
    <h3><?= e($edit ? t('Neuigkeit bearbeiten') : t('Neue Information')) ?></h3>
    <form method="post" action="<?= e(url('news')) ?>">
      <?= csrf_field() ?><input type="hidden" name="a" value="save"><input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
      <div class="f"><label><?= e(t('Titel')) ?></label><input type="text" name="title" required maxlength="255" value="<?= e($edit['title'] ?? '') ?>" placeholder="<?= e(t('z. B. Neue Crew-Shirts sind da')) ?>"></div>
      <div class="f"><label><?= e(t('Text')) ?></label><textarea name="body" rows="8" required><?= e($edit['body'] ?? '') ?></textarea></div>
      <div class="f"><label><?= e(t('Zu einem Event')) ?> <span class="muted" style="font-weight:400"><?= e(t('optional')) ?></span></label>
        <select name="event_id"><option value="0">–</option><?php foreach ($evs as $ev): ?><option value="<?= (int) $ev['id'] ?>" <?= (int) ($edit['event_id'] ?? 0) === (int) $ev['id'] ? 'selected' : '' ?>><?= e($ev['title']) ?> · <?= e(lu_date($ev['start_at'])) ?></option><?php endforeach; ?></select></div>
      <div class="f"><label class="check"><input type="checkbox" name="pinned" value="1" <?= !empty($edit['pinned']) ? 'checked' : '' ?>> <?= e(t('Als wichtig oben anheften')) ?></label>
        <label class="check"><input type="checkbox" name="mail" value="1" <?= $edit ? '' : 'checked' ?> <?= mail_enabled() ? '' : 'disabled' ?>> <?= e(t('Per Mail an das ganze Team senden')) ?></label>
        <?php if (!mail_enabled()): ?><small class="muted"><?= e(t('E-Mail ist noch nicht eingerichtet.')) ?></small><?php endif; ?></div>
      <div class="row"><button class="btn"><?= e($edit ? t('Speichern') : t('Veröffentlichen')) ?></button>
        <?php if ($edit): ?><a class="btn ghost" href="<?= e(url('news')) ?>"><?= e(t('Abbrechen')) ?></a><?php endif; ?></div>
      <p class="muted" style="font-size:13px;margin-bottom:0"><?= e(t('Die Mail geht in BCC an alle aktiven Mitglieder, jeweils mit Knöpfen und Hinweisen in ihrer Sprache. Deinen Text schickt das Portal so, wie du ihn schreibst.')) ?></p>
    </form>
  </div>
  <?php endif; ?>
</div>
