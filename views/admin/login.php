<!DOCTYPE html>
<html lang="zh-CN" data-theme="dark">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>登录 - 后台管理</title>
<link rel="stylesheet" href="<?= e(asset('assets/admin.css')) ?>">
</head>
<body class="login-body">
<div class="login-bg"></div>
<div class="login-card">
  <div class="login-logo">B</div>
  <h1>PHP Blog</h1>
  <p class="login-sub">登录后即可在后台创作与管理全站内容</p>
  <?php if (!empty($error)): ?><div class="alert alert-error"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="login-form">
    <?= csrf_field() ?>
    <label>用户名<input type="text" name="username" value="<?= e($_POST['username'] ?? 'admin') ?>" autocomplete="username" required autofocus></label>
    <label>密码<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn btn-primary btn-block" type="submit">登录后台</button>
  </form>
  <div class="login-hint">初始账号 admin / admin123，登录后请尽快修改密码</div>
  <a class="login-back" href="<?= e(url('home')) ?>">← 返回博客首页</a>
</div>
</body>
</html>
