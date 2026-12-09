<!doctype html>
<html lang="<?= e(lang()) ?>"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e($pageTitle ?? t('Anmelden')) ?> · <?= e(cfg('app_name', 'EventCrew-Family Team')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bangers&family=Lexend:wght@500;600;700&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css?v=<?= e(app_version()) ?>"><?php require APP_DIR . '/views/pwa_head.php'; ?>
</head><body>
<div class="login <?= e($authClass ?? '') ?>">
  <div class="art <?= !empty($artHtml) ? 'art-flyer' : '' ?>">
    <?php if (!empty($artHtml)): ?>
      <?= $artHtml ?>
    <?php else: ?>
    <img class="art-logo" src="<?= e($artImg ?? 'assets/logo-full.jpg') ?>" alt="EventCrew-Family">
    <div>
      <h1><?= $artTitle ?? t('Das Team hinter<br><span class="hl">jedem Event.</span>') ?></h1>
      <p><?= e($artText ?? t('Events mit allen Infos ansehen und dich für Schichten melden – alles an einem Ort.')) ?></p>
    </div>
    <small class="art-foot">© <?= date('Y') ?> EventCrew-Family · <?= e(t('Team-Portal')) ?></small>
    <?php endif; ?>
  </div>
  <div class="box">
    <div class="card">
      <?= lang_switch('auth') ?>
      <?php foreach (flash() as [$t, $m]): ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
