<?php
$glassUi = $actor !== null;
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
  <link rel="icon" type="image/svg+xml" href="<?= h(basePath()) ?>/assets/helpdesk-hd.svg">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
  <link rel="stylesheet" href="<?= h(basePath()) ?>/assets/app.css">
  <link rel="stylesheet" href="<?= h(basePath()) ?>/assets/glass.css">
</head>
<body class="glass-ui<?= $glassUi ? '' : ' glass-auth' ?>">
<div class="glass-orbit" aria-hidden="true"></div>
<a class="skip" href="#main-content">Bỏ qua đến nội dung</a>
<?php if ($glassUi): ?>
<div class="glass-frame">
  <aside class="glass-sidebar">
    <span class="glass-sidebar-light" aria-hidden="true"></span>
    <div class="glass-sidebar-header">
      <?php brandLink(landing($actor['role'])); ?>
      <button class="glass-sidebar-toggle" type="button" aria-controls="glass-sidebar-nav" aria-expanded="true" aria-label="Thu gọn thanh bên" title="Thu gọn thanh bên" hidden>
        <svg viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 5-5 5 5 5"/></svg>
        <img class="brand-mark" src="<?= h(basePath()) ?>/assets/helpdesk-hd.svg" width="28" height="28" alt="">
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
<header class="topbar">
  <div class="shell topbar-inner">
    <?php if ($glassUi): ?>
      <span class="glass-location"><?= h(ROLES[$actor['role']]) ?></span>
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
    <?php else: ?>
    <nav class="main-nav auth-nav" aria-label="Tài khoản">
      <a href="<?= h(url('login')) ?>"<?= $page==='login' ? ' aria-current="page"' : '' ?>>Đăng nhập</a>
      <a href="<?= h(url('register')) ?>"<?= $page==='register' ? ' aria-current="page"' : '' ?>>Đăng ký</a>
    </nav>
    <?php endif; ?>
  </div>
</header>
<main id="main-content" class="shell page<?= $actor ? '' : ' guest' ?>">
  <?php if (isset($_SESSION['flash'])): ?><div class="notice" role="status"><?= h($_SESSION['flash']) ?></div><?php unset($_SESSION['flash']); endif; ?>
