<?php $curRole = $curRole ?? 'staff'; ?>
<select name="role">
  <option value="staff"><?= e(t('Crew (meldet sich für Schichten)')) ?></option>
  <option value="admin" <?= $curRole === 'admin' ? 'selected' : '' ?>><?= e(t('Event-Manager (alles außer Updates, E-Mail, Cronjob)')) ?></option>
  <?php if (is_super()): ?><option value="superadmin" <?= $curRole === 'superadmin' ? 'selected' : '' ?>><?= e(t('Administrator (alles, für andere unsichtbar)')) ?></option><?php endif; ?>
</select>
