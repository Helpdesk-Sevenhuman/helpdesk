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
  <link rel="icon" type="image/png" href="<?= h(basePath()) ?>/assets/helpdesk-mark.png">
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
    <?php brandLink(landing($actor['role'])); ?>
    <nav class="glass-nav" aria-label="Điều hướng chính">
      <?php foreach ($workspaceLinks as $target=>$label): ?>
        <a href="<?= h(url($target)) ?>"<?= $page===$target ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
      <?php endforeach; ?>
      <?php if ($adminLinks): ?>
        <div class="glass-nav-divider"></div>
        <?php foreach ($adminLinks as $target=>$label): ?>
          <a href="<?= h(url($target)) ?>"<?= $page===$target ? ' aria-current="page"' : '' ?>><?= h($label) ?></a>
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
        <input type="search" name="q" maxlength="150" aria-label="Tìm yêu cầu" placeholder="Tìm yêu cầu…">
        <button type="submit" aria-label="Tìm kiếm"><span class="glass-search-icon" aria-hidden="true"></span></button>
      </form>
      <?php endif; ?>
    <?php else: ?>
      <?php brandLink('login'); ?>
    <?php endif; ?>
    <?php if ($actor): ?>
    <div class="top-actions">
      <details class="dropdown">
        <summary aria-label="Thông báo, <?= h($alerts['unread']??0) ?> chưa đọc"><span class="bell" aria-hidden="true"></span><?php if (!empty($alerts['unread'])): ?><b><?= h($alerts['unread']) ?></b><?php endif; ?></summary>
        <div class="popover-panel">
          <strong>Thông báo</strong>
          <?php notificationItems($alerts['items']??[]); ?>
          <a href="<?= h(url('notifications')) ?>">Xem tất cả</a>
        </div>
      </details>
      <details class="dropdown">
        <summary><span class="avatar" aria-hidden="true"><?= h(mb_strtoupper(mb_substr($actor['full_name'],0,1))) ?></span><span class="account-name"><?= h($actor['full_name']) ?></span></summary>
        <div class="popover-panel profile-menu">
          <small><?= h(ROLES[$actor['role']]) ?></small>
          <a href="<?= h(url('profile')) ?>">Hồ sơ</a>
          <form method="post" action="<?= h(url('logout')) ?>"><?= csrfField() ?><button type="submit" class="plain-button">Đăng xuất</button></form>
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
