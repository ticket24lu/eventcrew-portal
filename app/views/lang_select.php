<?php $curLang = $curLang ?? ''; ?>
<select name="lang">
  <?php if (!empty($withDefault)): ?><option value=""><?= e(t('Standard des Portals (%s)', LANGS[default_lang()])) ?></option><?php endif; ?>
  <?php foreach (LANGS as $k => $n): ?><option value="<?= e($k) ?>" <?= $curLang === $k ? 'selected' : '' ?>><?= e($n) ?></option><?php endforeach; ?>
</select>
