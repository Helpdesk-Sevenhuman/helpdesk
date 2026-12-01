<?php
$glassUi = $actor !== null;
$splitAuth = !$glassUi && in_array($page,['login','register','forgot','reset'],true)
    && (http_response_code()<400 || http_response_code()===422);
$navigation = $actor ? navigation($actor['role']) : [];
$adminLinks = array_intersect_key($navigation, array_flip(['admin','users','categories','sla']));
$workspaceLinks = array_diff_key($navigation,$adminLinks);
?>
<!doctype html>
<html lang="vi" data-type="software">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="page-type" content="software">
  <meta name="site-kind" content="software">
  <title><?= h($title) ?> · Helpdesk</title>
  <link rel="icon" type="image/svg+xml" href="<?= h(assetUrl('helpdesk-hd.svg')) ?>">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="<?= h(basePath()) ?>/assets/app.css">
  <link rel="stylesheet" href="<?= h(assetUrl('glass.css')) ?>">
  <?php if (($actor['role'] ?? '') === 'customer'): ?>
  <link rel="stylesheet" href="<?= h(assetUrl('chat.css')) ?>">
  <?php endif; ?>
</head>
<body class="glass-ui<?= $glassUi ? '' : ' glass-auth' ?><?= $splitAuth ? ' auth-split' : '' ?>">
<div class="glass-orbit" aria-hidden="true" style="--background-offset: -<?= (int)(fmod(microtime(true),15)*1000) ?>ms"></div>
<a class="skip" href="#main-content">Bỏ qua đến nội dung</a>
<?php if ($glassUi): ?>
<dialog id="mobile-sidebar" class="mobile-sidebar" aria-labelledby="mobile-sidebar-title">
  <div class="mobile-sidebar-header">
    <strong id="mobile-sidebar-title">Helpdesk</strong>
    <form method="dialog">
      <button type="submit" class="mobile-sidebar-close" aria-label="Đóng điều hướng" autofocus><?= uiIcon('cancel') ?></button>
    </form>
  </div>
  <div class="mobile-sidebar-links"></div>
</dialog>
<div class="glass-frame">
  <aside class="glass-sidebar">
    <span class="glass-sidebar-light" aria-hidden="true"></span>
    <div class="glass-sidebar-header">
      <?php brandLink(landing($actor['role'])); ?>
      <button class="glass-sidebar-toggle" type="button" aria-controls="glass-sidebar-nav" aria-expanded="true" aria-label="Thu gọn thanh bên" title="Thu gọn thanh bên" hidden>
        <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 5-5 5 5 5"/></svg>
        <img class="brand-mark" src="<?= h(assetUrl('helpdesk-hd.svg')) ?>" width="28" height="28" alt="">
      </button>
    </div>
    <nav id="glass-sidebar-nav" class="glass-nav" aria-label="Điều hướng chính">
      <?php foreach ($workspaceLinks as $target=>$label): ?>
        <?php sidebarLink($target,$label,$page); ?>
      <?php endforeach; ?>
      <?php if ($adminLinks): ?>
        <div class="glass-nav-divider"></div>
        <?php foreach ($adminLinks as $target=>$label): ?>
          <?php sidebarLink($target,$label,$page); ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </nav>
  </aside>
  <div class="glass-workspace">
<?php endif; ?>
<?php if (!$splitAuth): ?>
<header class="topbar">
  <div class="shell topbar-inner">
    <?php if ($glassUi): ?>
      <button class="mobile-menu-toggle" type="button" aria-controls="mobile-sidebar" aria-expanded="false" aria-haspopup="dialog" aria-label="Mở điều hướng" hidden>
        <img class="brand-mark" src="<?= h(assetUrl('helpdesk-hd.svg')) ?>" width="34" height="34" alt="">
      </button>
      <?php if ($actor['role']!=='customer'): ?>
        <span class="glass-location"><?= h(ROLES[$actor['role']]) ?></span>
      <?php endif; ?>
      <?php if ($page==='dashboard'): ?>
      <form class="glass-search" method="get" action="<?= h(basePath()) ?>/index.php">
        <input type="hidden" name="page" value="all">
        <input type="search" name="q" maxlength="150" aria-label="Tìm yêu cầu" placeholder="Tìm…">
        <button type="submit" aria-label="Tìm kiếm"><?= uiIcon('search') ?></button>
      </form>
      <?php endif; ?>
    <?php else: ?>
      <?php brandLink('login'); ?>
    <?php endif; ?>
    <?php if ($actor): ?>
    <div class="top-actions">
      <details class="dropdown">
        <summary aria-label="Thông báo, <?= h($alerts['unread']??0) ?> chưa đọc"><span class="bell" aria-hidden="true"></span><?php if (!empty($alerts['unread'])): ?><b><?= h($alerts['unread']) ?></b><?php endif; ?></summary>
        <div class="popover-panel notification-menu">
          <div class="menu-heading"><strong>Thông báo</strong></div>
          <div class="notification-menu-list"><?php notificationItems($alerts['items']??[]); ?></div>
          <a class="menu-action" href="<?= h(url('notifications')) ?>">Xem tất cả <span class="glass-arrow" aria-hidden="true"></span></a>
        </div>
      </details>
      <details class="dropdown">
        <summary aria-label="Tài khoản của <?= h($actor['full_name']) ?>"><?php accountAvatar($actor); ?><span class="account-name"><?= h($actor['full_name']) ?></span><span class="glass-account-arrow" aria-hidden="true"></span></summary>
        <div class="popover-panel profile-menu">
          <div class="menu-heading menu-identity">
            <?php accountAvatar($actor); ?>
            <div><strong><?= h($actor['full_name']) ?></strong><small><?= h(ROLES[$actor['role']]) ?></small></div>
          </div>
          <a class="menu-action" href="<?= h(url('profile')) ?>">Hồ sơ <span class="glass-arrow" aria-hidden="true"></span></a>
          <form method="post" action="<?= h(url('logout')) ?>"><?= csrfField() ?><button type="submit" class="plain-button menu-action"><?= uiIcon('logout') ?> Đăng xuất</button></form>
        </div>
      </details>
    </div>
    <?php endif; ?>
  </div>
</header>
<?php endif; ?>
<main id="main-content" class="shell page<?= $actor ? '' : ' guest' ?>">
  <?php if (isset($_SESSION['flash'])): ?><div class="notice" role="status"><?= h($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
