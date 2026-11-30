<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= tqr_e($title ?? $siteName) ?></title>
<link rel="icon" type="image/svg+xml" href="<?= tqr_url('assets/favicon.svg') ?>">
<link rel="stylesheet" href="<?= tqr_url('assets/css/style.css') ?>?v=<?= (int)@filemtime(ROOTPATH . 'assets/css/style.css') ?>">
<script>try{document.documentElement.setAttribute('data-theme',localStorage.getItem('tqr-theme')==='dark'?'dark':'light');}catch(e){}</script>
</head>
<body>
<header class="topbar">
  <div class="topbar-inner">
    <a class="brand" href="<?= tqr_url('/') ?>">
      <span class="brand-logo"><?= tqr_icon('zap', 'icon-lg') ?></span>
      <span class="brand-name"><?= tqr_e($siteName) ?></span>
    </a>
    <form class="topbar-search" action="<?= tqr_url('search') ?>" method="get" autocomplete="off">
      <input class="js-suggest-input" type="search" name="q" placeholder="搜索知识条目，如：flex / 事务 / async…" autocomplete="off">
      <button type="submit" title="搜索"><?= tqr_icon('search') ?></button>
      <div class="suggest-box js-suggest-box" hidden></div>
    </form>
    <nav class="topbar-actions">
      <button class="icon-btn" id="themeToggle" type="button" title="切换深色 / 浅色" aria-label="切换深色 / 浅色">
        <span class="theme-moon"><?= tqr_icon('moon') ?></span>
        <span class="theme-sun" hidden><?= tqr_icon('sun') ?></span>
      </button>
      <?php if ($user): ?>
        <?php if ($isAdmin): ?>
          <a class="topbar-link" href="<?= tqr_url('admin') ?>">管理</a>
        <?php endif; ?>
        <a class="topbar-link" href="<?= tqr_url('logout') ?>" title="退出 <?= tqr_e($user['username']) ?>">退出(<?= tqr_e($user['username']) ?>)</a>
      <?php else: ?>
        <a class="topbar-link" href="<?= tqr_url('login') ?>">登录</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
<?php foreach ($flash as $item): ?>
  <div class="alert alert-<?= tqr_e($item['t']) ?>"><?= tqr_e($item['m']) ?></div>
<?php endforeach; ?>
