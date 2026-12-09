<div class="card">
  <?php if (!$rows): ?><div class="empty"><b><?= e(t('Noch keine Einsätze')) ?></b><a href="<?= e(url('shifts')) ?>"><?= e(t('Zu den offenen Schichten')) ?> →</a></div><?php else: ?>
  <div class="scroll"><table class="tbl">
    <thead><tr><th><?= e(t('Datum')) ?></th><th><?= e(t('Event')) ?></th><th><?= e(t('Bereich')) ?></th><th><?= e(t('Zeit')) ?></th><th><?= e(t('Status')) ?></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
      <tr>
        <td><?= fdate($r['start_at'], false) ?></td>
        <td><a href="<?= e(url('info', ['id' => $r['event_id']])) ?>"><b><?= e($r['event_title']) ?></b></a></td>
        <td><?= e($r['position']) ?></td>
        <td><?= ftime($r['start_at']) ?>–<?= ftime($r['end_at']) ?></td>
        <td><?= status_badge($r['status']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php endif; ?>
</div>
