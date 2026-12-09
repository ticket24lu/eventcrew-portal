<?php
$me = me();
$cur = $GLOBALS['p'] ?? '';
$I = [   // kleine Linien-Icons (24x24)
    'home'     => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h5v-6h4v6h5V9.5"/>',
    'calendar' => '<rect x="3" y="4.5" width="18" height="16.5" rx="2"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/>',
    'users'    => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.6 3.3-5.5 6.5-5.5s5.9 1.9 6.5 5.5"/><circle cx="17.5" cy="9" r="2.5"/><path d="M17 14.5c2.4.1 4 1.6 4.5 4"/>',
    'receipt'  => '<path d="M6 2.5h12v19l-3-2-3 2-3-2-3 2z"/><path d="M9 7.5h6M9 11.5h6M9 15.5h3"/>',
    'scan'     => '<path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M7 12h10"/>',
    'settings' => '<circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.7 1.7 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.7 1.7 0 0 0-1.8-.3 1.7 1.7 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.1a1.7 1.7 0 0 0-1.1-1.5 1.7 1.7 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.7 1.7 0 0 0 .3-1.8 1.7 1.7 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.1a1.7 1.7 0 0 0 1.5-1.1 1.7 1.7 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.7 1.7 0 0 0 1.8.3H9a1.7 1.7 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.1a1.7 1.7 0 0 0 1 1.5 1.7 1.7 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.7 1.7 0 0 0-.3 1.8V9a1.7 1.7 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.1a1.7 1.7 0 0 0-1.5 1z"/>',
    'list'     => '<path d="M9 6h11M9 12h11M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>',
    'check'    => '<rect x="3" y="4.5" width="18" height="16.5" rx="2"/><path d="M3 9.5h18M8 2.5v4M16 2.5v4"/><path d="m8.5 15 2.5 2.5 4.5-5"/>',
    'more'     => '<circle cx="5" cy="12" r="1.6"/><circle cx="12" cy="12" r="1.6"/><circle cx="19" cy="12" r="1.6"/>',
    'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 4-6 8-6s7.2 2 8 6"/>',
    'news'     => '<path d="M4 5h13v14H6a2 2 0 0 1-2-2z"/><path d="M17 9h3v8a2 2 0 0 1-2 2"/><path d="M8 9h5M8 13h5M8 16h3"/>',
    'logout'   => '<path d="M15 4h3a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2h-3"/><path d="M10 17l-5-5 5-5M5 12h11"/>',
];
$icon = fn(string $n) => '<svg class="ic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $I[$n] . '</svg>';
// [Seite, Bezeichnung, Kurzname (Handy), Icon, Zaehler, unten auf dem Handy?]
$nav = []; $extra = [];
if ($me && role_is_manager($me['role'])) {
    $pend = (int) db_val("SELECT COUNT(*) FROM assignments WHERE status = 'pending'");
    $updLatest = json_decode((string) setting('update_latest', ''), true) ?: [];
    $updNew = is_super() && !empty($updLatest['version']) && version_compare($updLatest['version'], app_version(), '>') ? 1 : 0;
    $nav = [['dashboard', t('Übersicht'), t('Übersicht'), 'home', $pend], ['events', t('Events'), t('Events'), 'calendar', 0], ['staff', t('Team'), t('Team'), 'users', 0],
            ['news', t('Neuigkeiten'), t('News'), 'news', 0], ['settings', t('Einstellungen'), t('Mehr'), 'settings', $updNew]];
    $extra = [['account', t('Mein Konto'), 'user', 0]];
} elseif ($me) {
    $seen = (string) ($_COOKIE['ec_news_seen'] ?? '');
    $newCount = (int) db_val('SELECT COUNT(*) FROM news WHERE created_at > ?', [preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', $seen) ? $seen : (string) ($me['last_login'] ?? '2000-01-01')]);
    if ($cur === 'news') { setcookie('ec_news_seen', now(), ['expires' => time() + 365 * 86400, 'path' => '/', 'samesite' => 'Lax']); $newCount = 0; }
    $nav = [['dashboard', t('Start'), t('Start'), 'home', 0], ['shifts', t('Offene Schichten'), t('Offen'), 'list', 0], ['mine', t('Meine Einsätze'), t('Meine'), 'check', 0], ['news', t('Neuigkeiten'), t('News'), 'news', $newCount], ['account', t('Mein Konto'), t('Konto'), 'user', 0]];
}
$active = ['event' => 'events', 'info' => role_is_manager($me['role'] ?? null) ? 'events' : 'shifts', 'staff_edit' => 'staff'][$cur] ?? $cur;
// Handy: Leiste unten; beim Admin oeffnet "Mehr" Einstellungen, Konto, Abmelden
$tabs = $nav; $more = [];
if ($extra) { $more = [array_pop($tabs)]; foreach ($extra as $x) { $more[] = [$x[0], $x[1], $x[1], $x[2], $x[3]]; } }
$moreActive = in_array($active, array_column($more, 0), true);
$moreBadge = array_sum(array_column($more, 4));
?><!doctype html>
<html lang="<?= e(lang()) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= e(strip_tags((string) $title)) ?> · <?= e(cfg('app_name', 'EventCrew-Family Team')) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bangers&family=Lexend:wght@500;600;700&family=Work+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/app.css?v=<?= e(app_version()) ?>">
<meta name="csrf" content="<?= e(csrf_token()) ?>">
<?php require APP_DIR . '/views/pwa_head.php'; ?>
</head>
<body>
<header class="top"><div class="in">
  <a class="logo" href="<?= e(url('dashboard')) ?>"><img src="assets/logo.jpg" alt="EventCrew-Family"><b class="brand-t">EventCrew<em>-Family</em></b></a>
  <?php if ($me): ?>
  <nav class="nav" aria-label="<?= e(t('Menü')) ?>">
    <?php foreach ($nav as [$k, $label, $short, $ic, $badge]): ?>
      <a href="<?= e(url($k)) ?>" class="<?= $active === $k ? 'on' : '' ?>" title="<?= e($label) ?>"><?= $icon($ic) ?><span class="lbl"><?= e($label) ?></span><?= $badge ? '<span class="dot">' . $badge . '</span>' : '' ?></a>
    <?php endforeach; ?>
  </nav>
  <?= lang_switch('hdr') ?>
  <details class="dd usermenu">
    <summary aria-label="<?= e(t('Profilmenü')) ?>">
      <span class="name"><b><?= e($me['name']) ?></b><small><?= e(role_label($me['role'])) ?></small></span>
      <span class="av"><?= initials($me['name']) ?><?= array_sum(array_column($extra, 3)) ? '<i class="pip"></i>' : '' ?></span>
      <svg class="caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="m6 9 6 6 6-6"/></svg>
    </summary>
    <div class="menu">
      <div class="mh"><b><?= e($me['name']) ?></b><small><?= e($me['email']) ?></small></div>
      <?php foreach ($extra as [$k, $label, $ic, $badge]): ?>
        <a href="<?= e(url($k)) ?>" class="<?= $active === $k ? 'on' : '' ?>"><?= $icon($ic) ?><?= e($label) ?><?= $badge ? '<span class="dot">' . e(t('Update')) . '</span>' : '' ?></a>
      <?php endforeach; ?>
      <?php if (!$extra): ?><a href="<?= e(url('account')) ?>"><?= $icon('user') ?><?= e(t('Mein Konto')) ?></a><?php endif; ?>
      <a href="<?= e(url('logout')) ?>"><?= $icon('logout') ?><?= e(t('Abmelden')) ?></a>
    </div>
  </details>
  <?php endif; ?>
</div></header>
<section class="hero"><div class="in">
  <div><h1><?= e($title) ?></h1><?php if (!empty($sub)): ?><p><?= e($sub) ?></p><?php endif; ?></div>
  <div class="row"><?= $heroActions ?></div>
</div></section>
<main class="main">
  <?php foreach (flash() as [$t, $m]): ?><div class="flash <?= e($t) ?>"><?= e($m) ?></div><?php endforeach; ?>
  <?= $content ?>
  <p class="muted" style="text-align:center;font-size:12px;margin-top:30px"><?= e(cfg('app_name')) ?> · <?= e(t('Version')) ?> <?= e(app_version()) ?></p>
  <div style="display:flex;justify-content:center;margin-top:6px"><?= lang_switch('foot up') ?></div>
  <div style="display:flex;justify-content:center;margin-top:14px"><?php require APP_DIR . '/views/powered.php'; ?></div>
</main>
<?php if ($me): ?>
<nav class="tabbar" aria-label="<?= e(t('Menü')) ?>">
  <?php foreach ($tabs as [$k, $label, $short, $ic, $badge]): ?>
    <a href="<?= e(url($k)) ?>" class="<?= $active === $k ? 'on' : '' ?>"><span class="tb-i"><?= $icon($ic) ?><?= $badge ? '<span class="dot">' . $badge . '</span>' : '' ?></span><span><?= e($short) ?></span></a>
  <?php endforeach; ?>
  <?php if ($more): ?>
    <button type="button" class="<?= $moreActive ? 'on' : '' ?>" data-sheet-open><span class="tb-i"><?= $icon('more') ?><?= $moreBadge ? '<span class="dot">' . $moreBadge . '</span>' : '' ?></span><span><?= e(t('Mehr')) ?></span></button>
  <?php endif; ?>
</nav>
<?php if ($more): ?>
<div class="sheet" id="moreSheet" hidden>
  <div class="sheet-bg" data-sheet-close></div>
  <div class="sheet-card" role="dialog" aria-label="<?= e(t('Mehr')) ?>">
    <div class="sheet-grip"></div>
    <?php foreach ($more as [$k, $label, $short, $ic, $badge]): ?>
      <a href="<?= e(url($k)) ?>" class="<?= $active === $k ? 'on' : '' ?>"><?= $icon($ic) ?><span><?= e($label) ?></span><?= $badge ? '<span class="dot">' . e(t('Update')) . '</span>' : '' ?></a>
    <?php endforeach; ?>
    <a href="<?= e(url('logout')) ?>"><?= $icon('logout') ?><span><?= e(t('Abmelden')) ?></span></a>
  </div>
</div>
<?php endif; ?>
<?php endif; ?>
<?php require APP_DIR . '/views/pwa_install.php'; ?>
<script src="assets/app.js?v=<?= e(app_version()) ?>"></script>
</body>
</html>
