<div class="card">
  <?php if (!$rows): ?><div class="empty"><b>Noch keine Einsätze</b><a href="<?= e(url('shifts')) ?>">Zu den offenen Schichten →</a></div><?php else: ?>
  <div class="scroll"><table class="tbl">
    <thead><tr><th>Datum</th><th>Event</th><th>Position</th><th>Zeit</th><th>Status</th></tr></thead>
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
