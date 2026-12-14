<?php
/**
 * 首次安装向导：环境自检 → 创建管理员账号 → 写入安装锁
 * 安装完成后本文件自锁，防止被再次访问覆盖账号。
 */
require_once __DIR__ . '/includes/bootstrap.php';

$lockFile = dirname(DB_FILE) . '/install.lock';
$step = (string)($_POST['step'] ?? 'check');
$error = '';

/* 已完成安装则直接拒绝，避免重装覆盖账号 */
if (is_installed() || file_exists($lockFile)) {
    http_response_code(403);
    $step = 'locked';
}

/* 环境自检项 */
$checks = [
    'PHP 版本 ≥ 7.3'      => version_compare(PHP_VERSION, '7.3.0', '>='),
    'pdo_sqlite 扩展'     => extension_loaded('pdo_sqlite'),
    'data/ 目录可写'      => is_writable(dirname(DB_FILE)),
    'uploads/ 目录可写'   => is_writable(__DIR__ . '/uploads'),
];
$canInstall = !in_array(false, $checks, true);

/* 提交：创建管理员 */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $error = '表单校验失败，请刷新页面重试';
    } elseif ($step === 'install') {
        if (!$canInstall) {
            $error = '环境自检未通过，请先解决上方问题';
        } else {
            $username = trim((string)($_POST['username'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $confirm  = (string)($_POST['confirm'] ?? '');
            if ($username === '' || !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) {
                $error = '用户名需为 3-30 位字母、数字或下划线';
            } elseif (strlen($password) < 8) {
                $error = '密码至少 8 位';
            } elseif ($password !== $confirm) {
                $error = '两次输入的密码不一致';
            } else {
                try {
                    $db = DB::get();
                    $db->exec('BEGIN IMMEDIATE');
                    $exists = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn();
                    if ($exists > 0) {
                        $db->exec('ROLLBACK');
                        throw new RuntimeException('博客已完成安装');
                    }
                    $db->prepare('INSERT INTO users (username, password_hash, created_at) VALUES (?, ?, ?)')
                        ->execute([$username, password_hash($password, PASSWORD_DEFAULT), date('Y-m-d H:i:s')]);
                    $db->exec('COMMIT');
                    @file_put_contents($lockFile, date('Y-m-d H:i:s'));
                    $step = 'done';
                } catch (Throwable $e) {
                    $error = '创建管理员失败：' . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>安装 - PHP Blog</title>
<link rel="stylesheet" href="<?= e(asset('assets/admin.css')) ?>">
<style>
body.install-body{min-height:100vh;display:flex;align-items:center;justify-content:center;padding:24px;box-sizing:border-box}
.install-card{width:100%;max-width:460px;background:var(--ad-panel);border:1px solid var(--ad-border);border-radius:14px;padding:32px}
.install-logo{width:48px;height:48px;border-radius:12px;background:var(--ad-brand);color:#fff;display:grid;place-items:center;font-size:22px;font-weight:600;margin:0 auto 14px}
.install-card h1{text-align:center;font-size:20px;margin:0 0 6px}
.install-sub{text-align:center;font-size:13px;color:var(--ad-dim);margin:0 0 24px}
.steps{display:flex;gap:6px;margin:0 0 22px}
.step{flex:1;height:4px;border-radius:4px;background:var(--ad-panel-2)}
.step.on,.step.done{background:var(--ad-brand)}
.check-row{display:flex;align-items:center;justify-content:space-between;padding:9px 0;border-bottom:1px solid var(--ad-border);font-size:13px}
.check-ok{color:var(--ad-green)}.check-no{color:var(--ad-red)}
.install-card label{display:block;font-size:13px;margin:14px 0 6px}
.install-card input[type=text],.install-card input[type=password]{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid var(--ad-border);border-radius:8px;background:var(--ad-panel-2);color:var(--ad-text);font-size:14px}
.install-card .btn{margin-top:20px}
.field-hint{display:block;font-size:12px;color:var(--ad-dim);margin-top:5px}
.tip{background:var(--ad-panel-2);border:1px solid var(--ad-border);border-radius:8px;padding:12px 14px;font-size:12px;line-height:1.7;margin-top:16px;color:var(--ad-text)}
.warn{background:rgba(232,96,96,.12);border:1px solid rgba(232,96,96,.35);color:#ff9b9b;border-radius:8px;padding:12px 14px;font-size:13px;margin-bottom:16px}
</style>
</head>
<body class="admin-body install-body">
<div class="install-card">
  <div class="install-logo">B</div>
  <h1>PHP Blog 安装向导</h1>
  <p class="install-sub">三步完成部署，无需数据库账号或构建工具</p>

  <?php if ($step === 'locked'): ?>
  <div class="tip">博客已完成安装。为保护账号安全，安装向导已自动锁定。<br>如确需重装，请删除 <code>data/install.lock</code> 并清空 users 表。</div>
  <?php elseif ($step === 'done'): ?>
  <div class="steps"><span class="step done"></span><span class="step done"></span><span class="step done"></span></div>
  <div class="check-row"><span>环境自检</span><span class="check-ok">✓ 通过</span></div>
  <div class="check-row"><span>创建管理员账号</span><span class="check-ok">✓ 完成</span></div>
  <div class="check-row"><span>写入安装锁</span><span class="check-ok">✓ 完成</span></div>
  <div class="tip">安装完成！现在可以进入后台创作内容了。</div>
  <a class="btn btn-primary btn-block" href="<?= e(admin_url('dashboard')) ?>">进入后台</a>
  <?php else: ?>

  <div class="steps">
    <span class="step <?= $step === 'check' ? 'on' : 'done' ?>"></span>
    <span class="step <?= $step === 'create' ? 'on' : '' ?>"></span>
    <span class="step"></span>
  </div>

  <?php if ($error): ?><div class="warn"><?= e($error) ?></div><?php endif; ?>

  <?php if ($step === 'check'): ?>
    <?php foreach ($checks as $label => $ok): ?>
      <div class="check-row"><span><?= e($label) ?></span><span class="<?= $ok ? 'check-ok' : 'check-no' ?>"><?= $ok ? '✓' : '✗' ?></span></div>
    <?php endforeach; ?>
    <?php if ($canInstall): ?>
    <form method="post"><?= csrf_field() ?><input type="hidden" name="step" value="form">
      <button class="btn btn-primary btn-block" type="submit">下一步：创建管理员</button>
    </form>
    <?php else: ?>
    <div class="warn">请将 <code>data/</code> 与 <code>uploads/</code> 目录设为可写（755 或 777），并启用 pdo_sqlite 扩展后刷新本页。</div>
    <?php endif; ?>

  <?php elseif ($step === 'form'): ?>
    <form method="post">
      <?= csrf_field() ?><input type="hidden" name="step" value="install">
      <label>管理员用户名
        <input type="text" name="username" value="<?= e($_POST['username'] ?? '') ?>" autocomplete="username" required autofocus>
        <span class="field-hint">3-30 位字母、数字或下划线</span>
      </label>
      <label>密码
        <input type="password" name="password" autocomplete="new-password" required>
        <span class="field-hint">至少 8 位，建议使用字母 + 数字组合</span>
      </label>
      <label>确认密码
        <input type="password" name="confirm" autocomplete="new-password" required>
      </label>
      <button class="btn btn-primary btn-block" type="submit">完成安装</button>
    </form>
    <a class="login-back" href="<?= e(base_url() . '/install.php') ?>">← 返回上一步</a>
  <?php endif; ?>

  <?php endif; ?>
</div>
</body>
</html>
