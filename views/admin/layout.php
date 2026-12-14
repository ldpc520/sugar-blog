<?php $adminUser = $adminUser ?? current_admin_user(); $versionCheck = check_remote_version(); ?>
<!DOCTYPE html>
<html lang="zh-CN" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($title) ?> - 后台管理</title>
<meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<link rel="stylesheet" href="<?= e(asset('assets/admin.css')) ?>">
</head>
<body class="admin-body">
<div class="admin-shell">

  <aside class="sidebar" id="sidebar">
    <div class="sidebar-brand">
      <div class="sidebar-logo">B</div>
      <div><strong>PHP Blog</strong><small>后台管理</small></div>
    </div>
    <nav class="side-nav">
      <div class="nav-group-title">工作台</div>
      <a class="side-link<?= $active === 'dashboard' ? ' active' : '' ?>" href="<?= e(admin_url('dashboard')) ?>"><span class="side-icon">◈</span>概览</a>

      <div class="nav-group-title">内容管理</div>
      <a class="side-link<?= $active === 'posts' ? ' active' : '' ?>" href="<?= e(admin_url('posts')) ?>"><span class="side-icon">▤</span>文章管理</a>
      <a class="side-link<?= in_array($active, ['post-new', 'post-edit']) ? ' active' : '' ?>" href="<?= e(admin_url('post-new')) ?>"><span class="side-icon">✎</span>写文章</a>
      <a class="side-link<?= $active === 'categories' ? ' active' : '' ?>" href="<?= e(admin_url('categories')) ?>"><span class="side-icon">▦</span>分类管理</a>
      <a class="side-link<?= $active === 'tags' ? ' active' : '' ?>" href="<?= e(admin_url('tags')) ?>"><span class="side-icon">⌗</span>标签管理</a>

      <div class="nav-group-title">站点配置</div>
      <a class="side-link<?= $active === 'settings' ? ' active' : '' ?>" href="<?= e(admin_url('settings')) ?>"><span class="side-icon">⚙</span>站点设置</a>
      <a class="side-link" href="<?= e(admin_url('settings', ['tab' => 'appearance'])) ?>"><span class="side-icon">◐</span>外观主题</a>
      <a class="side-link" href="<?= e(admin_url('settings', ['tab' => 'announcement'])) ?>"><span class="side-icon">◉</span>公告弹窗</a>
      <a class="side-link" href="<?= e(admin_url('settings', ['tab' => 'links'])) ?>"><span class="side-icon">⇄</span>友情链接</a>

      <div class="nav-group-title">系统</div>
      <a class="side-link<?= $active === 'profile' ? ' active' : '' ?>" href="<?= e(admin_url('profile')) ?>"><span class="side-icon">♙</span>账号设置</a>
      <a class="side-link<?= $active === 'backup' ? ' active' : '' ?>" href="<?= e(admin_url('backup')) ?>"><span class="side-icon">▣</span>数据备份</a>
      <a class="side-link<?= $active === 'upgrade' ? ' active' : '' ?>" href="<?= e(admin_url('upgrade')) ?>"><span class="side-icon">⬆</span>系统升级<?php if (!empty($versionCheck['has_update'])): ?><span class="side-badge">新版本</span><?php endif; ?></a>
      <a class="side-link" href="<?= e(url('home')) ?>" target="_blank"><span class="side-icon">↗</span>查看网站</a>
    </nav>
    <div class="sidebar-foot">
      <div class="user-chip"><span class="user-avatar"><?= e(mb_substr($adminUser['username'] ?? 'A', 0, 1)) ?></span><span><?= e($adminUser['username'] ?? 'admin') ?></span></div>
      <form method="post" action="<?= e(admin_url('logout')) ?>" style="margin:0"><?= csrf_field() ?><button type="submit" class="logout-link" style="background:none;border:0;cursor:pointer;width:100%">退出登录</button></form>
    </div>
  </aside>

  <main class="admin-main">
    <header class="admin-topbar">
      <button class="topbar-menu" id="sidebar-toggle" aria-label="菜单">☰</button>
      <div class="breadcrumb-top">后台 / <strong><?= e($title) ?></strong></div>
      <div class="topbar-right"><span class="topbar-dot"></span>系统运行正常</div>
    </header>

    <div class="admin-content">
      <?php if (!empty($versionCheck['has_update']) && $active !== 'upgrade'): ?>
        <div class="alert alert-update">发现新版本 v<?= e($versionCheck['latest']) ?>（当前 v<?= e(BLOG_VERSION) ?>），<a href="<?= e(admin_url('upgrade')) ?>">去升级 →</a></div>
      <?php endif; ?>
      <?php foreach (flash_get() as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
      <?php endforeach; ?>

      <?php require $bodyFile; ?>
    </div>
  </main>
</div>
<script src="<?= e(asset('assets/admin.js')) ?>"></script>
</body>
</html>
